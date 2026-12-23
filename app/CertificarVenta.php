<?php

namespace App;

use App\Models\Venta;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CertificarVenta extends TekraDemo
{
    public const DISPONIBLES = ['Pendiente', 'XML local', 'Rechazada en pruebas', 'Rechazada'];

    public static function permitido(): bool
    {
        return (EntornoFel::sandbox() || EntornoFel::real()) && auth()->user()?->permite('ventas.fel');
    }

    public static function disponible(Venta $v): bool
    {
        return self::permitido() && ! $v->uuid && in_array($v->estado, self::DISPONIBLES, true);
    }

    public static function confirmacion(Venta $record): string
    {
        $r = $record->receptor;

        return 'Receptor: '.($r['nombre'] ?? 'Sin nombre').' · NIT: '.($r['nit'] ?? 'Sin NIT').' · Dirección: '.($r['direccion'] ?? 'Sin dirección').' · Total Q '.number_format($record->total / 100, 2).'. '.(EntornoFel::real() ? 'Se emitirá la factura con las credenciales reales de Tekra.' : 'Tekra recibirá estos datos por HTTP sin cifrar. Usa únicamente datos ficticios.');
    }

    public function certificar(Venta $venta): void
    {
        abort_unless(self::permitido(), 403);
        $v = $venta->fresh(['detalles']);
        if (! self::disponible($v)) {
            return;
        }
        $c = EntornoFel::conexion();
        Libro::validar($v->total > 0 && $v->detalles->sum('importe') == $v->total, 'Los importes del detalle no coinciden con la venta.');
        $prefijo = ($c['prefijo'] ?? 'GT').strtoupper(Str::random(16));
        $id = $prefijo.'-'.$v->id;
        $xml = $this->factura($v, $prefijo);
        $auth = ['pn_id_origen' => $c['origen'] ?? 'Gestion', 'pn_ip_origen' => $c['ip'], 'pn_firmar_emisor' => 'SI', 'pn_validar_identificador' => 'SI', 'pn_retornar_pdf' => 'SI'];
        foreach (['usuario', 'clave', 'cliente', 'contrato'] as $k) {
            $auth['pn_'.$k] = $c[$k];
        }
        $req = ['Autenticacion' => $auth, 'Documento' => new \SoapVar('<Documento><![CDATA['.$xml.']]></Documento>', XSD_ANYXML)];
        $aviso = "Confirma con Tekra la referencia $id antes de reenviar.";
        $ok = Venta::whereKey($v->id)->whereNull('uuid')->where('estado', $v->estado)->where('fel_referencia', $v->fel_referencia)->update(['estado' => 'En revisión', 'fel_referencia' => $id, 'fel_aviso' => $aviso]);
        if (! $ok) {
            return;
        }
        try {
            $v->refresh();
            $res = $this->enviar($c, $req);
            $info = json_decode($res->ResultadoCertificacion, true, 512, JSON_THROW_ON_ERROR);
            if (! isset($info['error']) || ! is_numeric($info['error'])) {
                throw new \RuntimeException;
            }
            if ((int) $info['error'] !== 0) {
                if (! empty($res->NumeroAutorizacion) || ! empty($res->DocumentoCertificado)) {
                    throw new \RuntimeException;
                }
                $codigo = (int) $info['error'];
                $msg = "Rechazo de Tekra ($codigo). Referencia $id.";
                $v->update(['estado' => 'Rechazada', 'fel_aviso' => $msg]);
                Notification::make()->warning()->title($msg)->persistent()->send();

                return;
            }
            [$uuid,$signed] = $this->leerXml($res, $v, $id);
            EntornoFel::validarEmisor($signed, $c);
            $qr = CodigoFactura::imagen($res->CodigoQR ?? null);
            $pdf = base64_decode((string) ($res->RepresentacionGrafica ?? ''), true);
            $valido = $pdf !== false && str_starts_with($pdf, '%PDF-') && str_contains(substr($pdf, -1024), '%%EOF');
            DB::transaction(function () use ($uuid, $signed, $v, $valido, $pdf, $id, $qr) {
                if ($valido) {
                    DB::table('fel_archivos')->insert(['venta_id' => $v->id, 'pdf_base64' => base64_encode($pdf), 'created_at' => now(), 'updated_at' => now()]);
                }
                $v->update(['fel_origen' => EntornoFel::origen(), 'fel_qr' => $qr, 'uuid' => $uuid, 'xml' => $signed, 'estado' => 'Certificada', 'fel_pdf' => $valido, 'fel_aviso' => $valido ? null : "Tekra no devolvió un PDF válido. Solicítalo con la referencia $id."]);
            });
        } catch (\Throwable) {
            Notification::make()->danger()->title('Certificación sin confirmar')->body($aviso)->persistent()->send();

            return;
        }
        $notification = Notification::make()->title('Certificación recibida')->body("UUID $uuid".($valido ? ' · PDF y XML disponibles.' : ' · PDF pendiente. No vuelvas a certificar.'));
        ($valido ? $notification->success() : $notification->warning())->persistent()->send();
    }

    public static function receptor(Venta $venta): array
    {
        $r = $venta->receptor;
        $nit = Nit::normalizar((string) ($r['nit'] ?? ''));
        if ($nit === 'C/F') {
            $nit = 'CF';
        }
        Libro::validar($nit === 'CF' || preg_match('/^\d{1,19}[\dK]$/D', $nit), 'El NIT de la venta está vacío o tiene formato incorrecto. Solo usa CF para consumidor final.');
        $nombre = trim((string) ($r['nombre'] ?? ''));
        $direccion = trim((string) ($r['direccion'] ?? ''));
        if ($nit === 'CF' && $nombre === '') {
            $nombre = 'CONSUMIDOR FINAL';
        }
        Libro::validar($nombre !== '' && $direccion !== '', 'Faltan el nombre o la dirección del cliente en esta venta.');

        return compact('nit', 'nombre', 'direccion');
    }

    public function factura(Venta $venta, string $prefijo): string
    {
        $v = clone $venta;
        $v->created_at = now();
        $v->receptor = self::receptor($venta);
        $e = ['nit' => '107346834', 'nombre' => 'TEKRA SOCIEDAD ANONIMA', 'comercial' => 'TEKRA SOCIEDAD ANONIMA', 'establecimiento' => '1', 'direccion' => '19 CALLE 18-48', 'postal' => '01010', 'municipio' => 'GUATEMALA', 'departamento' => 'GUATEMALA', 'prefijo' => $prefijo];
        if (EntornoFel::real()) {
            $e = array_replace(EntornoFel::conexion(), ['prefijo' => $prefijo]);
        }
        $xml = trim(view('fact', ['e' => $e, 'v' => $v, 'fmt' => fn ($n) => number_format($n / 1000000, 6, '.', '')])->render());
        Libro::validar(simplexml_load_string($xml, options: LIBXML_NONET) !== false, 'XML de factura inválido.');

        return $xml;
    }

    private function leerXml(object $res, Venta $v, string $id): array
    {
        $xml = (string) ($res->DocumentoCertificado ?? '');
        if (! str_contains($xml, '<')) {
            $xml = base64_decode($xml, true) ?: '';
        }
        if (! $xml || stripos($xml, '<!DOCTYPE') !== false) {
            throw new \RuntimeException;
        }
        $doc = simplexml_load_string($xml, options: LIBXML_NONET);
        if ($doc === false || $doc->getName() !== 'GTDocumento') {
            throw new \RuntimeException;
        }
        $valor = fn ($campo) => trim((string) ($doc->xpath('//*[local-name()="'.$campo.'"]')[0] ?? ''));
        $uuid = $valor('NumeroAutorizacion');
        $destino = $doc->xpath('//*[local-name()="DatosEmision"]/*[local-name()="Receptor"]')[0] ?? null;
        if ($destino === null || Nit::normalizar((string) $destino->attributes()['IDReceptor']) !== self::receptor($v)['nit']) {
            throw new \RuntimeException('Receptor distinto al enviado.');
        }
        if (! Str::isUuid($uuid) || (! empty($res->NumeroAutorizacion) && strcasecmp($uuid, trim($res->NumeroAutorizacion)) !== 0)
        || ! is_numeric($valor('GranTotal')) || round((float) $valor('GranTotal') * 100) != (int) $v->total
        || ($valor('DECertificador') !== '' && $valor('DECertificador') !== $id)) {
            throw new \RuntimeException;
        }

        return [$uuid, $xml];
    }
}
