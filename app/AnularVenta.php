<?php

namespace App;

use App\Models\Anulacion;
use App\Models\Venta;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AnularVenta
{
    public static function disponible(Venta $v): bool
    {
        return auth()->user()?->permite('ventas.anular') && EntornoFel::coincide($v) && Str::isUuid($v->uuid ?? '') && $v->xml
        && in_array($v->estado, ['Certificada', 'Certificada en pruebas'], true);
    }

    public function solicitar(Venta $venta, string $motivo): void
    {
        abort_unless(auth()->user()?->permite('ventas.anular'), 403);
        $motivo = trim(preg_replace("/\s+/u", ' ', $motivo));
        Libro::validar($motivo !== '' && mb_strlen($motivo) <= 255 && ! preg_match('/[\x00-\x1f]/', $motivo), 'Indica el motivo de anulación en una línea de hasta 255 caracteres.');
        $cfg = EntornoFel::conexion();
        $a = DB::transaction(function () use ($venta, $motivo, $cfg) {
            $v = Venta::lockForUpdate()->findOrFail($venta->id);
            Libro::validar(self::disponible($v), 'La factura ya está anulada, en revisión o no está certificada.');
            $xml = $this->documento($v, $motivo);
            EntornoFel::validarEmisor($v->xml, $cfg);
            RevertirVenta::originales($v);
            $a = Anulacion::create(['venta_id' => $v->id, 'user_id' => auth()->id(), 'estado' => 'pendiente', 'motivo' => $motivo, 'solicitud' => $xml, 'estado_anterior' => $v->estado]);
            $v->update(['estado' => Venta::REVISION, 'fel_aviso' => 'Confirma el resultado con Tekra antes de repetir cualquier operación.']);

            return $a;
        });
        try {
            $r = $this->enviar($cfg, $a->solicitud);
            $info = json_decode($r->ResultadoAnulacion, true, 512, JSON_THROW_ON_ERROR);
            $xml = trim((string) ($r->AnulacionCertificada ?? ''));
            if (! isset($info['error']) || ! preg_match('/^\d+$/D', (string) $info['error'])) {
                throw new \RuntimeException;
            }
            if ((int) $info['error'] !== 0) {
                if ($xml !== '' || stripos($r->EstadoDocumento ?? '', 'ANUL') !== false) {
                    throw new \RuntimeException;
                }
                $msg = 'Tekra rechazó la solicitud. Código '.(int) $info['error'].'. Verifica el estado de la factura con Tekra.';
                DB::transaction(function () use ($a, $msg) {
                    $v = Venta::lockForUpdate()->findOrFail($a->venta_id);
                    $a->update(['estado' => 'rechazada']);
                    $v->update(['estado' => $a->estado_anterior, 'fel_aviso' => $msg]);
                });
                Notification::make()->danger()->title($msg)->persistent()->send();

                return;
            }
            if (! str_contains($xml, '<')) {
                $xml = base64_decode($xml, true) ?: '';
            }
            if ((filled($r->EstadoDocumento ?? null) && ! in_array(strtoupper(trim($r->EstadoDocumento)), ['ANULADO', 'ANULADA'], true)) || ! $this->corresponde($xml, $a->solicitud)) {
                throw new \RuntimeException;
            }
            $bin = base64_decode((string) ($r->RepresentacionGrafica ?? ''), true);
            $pdf = ($bin && str_starts_with($bin, '%PDF-') && str_contains(substr($bin, -1024), '%%EOF')) ? base64_encode($bin) : null;
            DB::transaction(function () use ($a, $xml, $pdf) {
                $v = Venta::lockForUpdate()->findOrFail($a->venta_id);
                $a->update(['pdf_tekra' => $pdf, 'estado' => 'confirmada', 'respuesta' => $xml, 'confirmada_at' => now()]);
                $v->update(['estado' => Venta::CONFIRMADA, 'fel_aviso' => 'Tekra confirmó la anulación. Falta aplicar la reversión local.']);
            });
        } catch (\Throwable) {
            Notification::make()->warning()->title('Anulación en revisión')->body('Resultado incierto. No se reenvió la solicitud ni se modificaron los saldos. Verifica el UUID con Tekra.')->persistent()->send();

            return;
        }
        $this->finalizar($venta->id);
    }

    public function finalizar(int $id): void
    {
        abort_unless(auth()->user()?->permite('ventas.anular'), 403);
        try {
            RevertirVenta::aplicar($id);
            Notification::make()->success()->title('Factura anulada')->body('Se reintegraron las existencias y se revirtieron cobros y partidas.')->send();
        } catch (\Throwable $e) {
            report($e);
            Notification::make()->danger()->title('Falta aplicar la reversión local')->body('Usa Completar reversión. No se volverá a enviar a Tekra.')->persistent()->send();
        }
    }

    public function documento(Venta $v, string $motivo): string
    {
        Libro::validar(! str_contains(strtoupper($v->xml), '<!DOCTYPE'), 'Documento FEL inválido.');
        $original = simplexml_load_string($v->xml, options: LIBXML_NONET);
        Libro::validar($original !== false, 'No se pudo leer el XML de la factura.');
        $dte = $original->children('http://www.sat.gob.gt/dte/fel/0.2.0')->SAT->DTE;
        $datos = $dte->DatosEmision;
        $uuid = trim((string) $dte->Certificacion->NumeroAutorizacion);
        Libro::validar(Str::isUuid($uuid) && strcasecmp($uuid, $v->uuid) === 0 && (int) round((float) (string) $datos->Totales->GranTotal * 100) === $v->total, 'El UUID o importe del XML no coincide con la venta.');
        $attrs = ['ID' => 'DatosAnulacion', 'NumeroDocumentoAAnular' => $uuid, 'NITEmisor' => (string) $datos->Emisor->attributes()['NITEmisor'], 'IDReceptor' => (string) $datos->Receptor->attributes()['IDReceptor'], 'FechaEmisionDocumentoAnular' => (string) $datos->DatosGenerales->attributes()['FechaHoraEmision'], 'FechaHoraAnulacion' => now()->toIso8601String(), 'MotivoAnulacion' => $motivo];
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $ns = 'http://www.sat.gob.gt/dte/fel/0.1.0';
        $root = $doc->appendChild($doc->createElementNS($ns, 'dte:GTAnulacionDocumento'));
        $root->setAttribute('Version', '0.1');
        $sat = $root->appendChild($doc->createElementNS($ns, 'dte:SAT'));
        $an = $sat->appendChild($doc->createElementNS($ns, 'dte:AnulacionDTE'));
        $an->setAttribute('ID', 'DatosCertificados');
        $general = $an->appendChild($doc->createElementNS($ns, 'dte:DatosGenerales'));
        foreach ($attrs as $key => $value) {
            Libro::validar(filled($value), 'Faltan datos del documento certificado.');
            $general->setAttribute($key, $value);
        }

        return $doc->saveXML($root);
    }

    public function corresponde(string $xml, string $solicitud): bool
    {
        if (! $xml || stripos($xml, '<!DOCTYPE') !== false) {
            return false;
        }
        $datos = function ($s) {
            $doc = simplexml_load_string($s, options: LIBXML_NONET);
            if ($doc === false || $doc->getName() !== 'GTAnulacionDocumento') {
                return null;
            }

            return $doc->xpath('//*[local-name()="AnulacionDTE"]/*[local-name()="DatosGenerales"]')[0] ?? null;
        };
        $acuse = simplexml_load_string($xml, options: LIBXML_NONET);
        if ($acuse === false || ! trim((string) ($acuse->xpath('//*[local-name()="AnulacionDTE"]/*[local-name()="Certificacion"]/*[local-name()="FechaHoraCertificacion"]')[0] ?? ''))) {
            return false;
        }
        $uno = $datos($xml);
        $dos = $datos($solicitud);
        if ($uno === null || $dos === null) {
            return false;
        }
        foreach (['NumeroDocumentoAAnular', 'NITEmisor', 'IDReceptor'] as $k) {
            if (! filled((string) $dos[$k]) || strcasecmp((string) $uno[$k], (string) $dos[$k]) !== 0) {
                return false;
            }
        }

        return true;
    }

    protected function enviar(array $cfg, string $xml): object
    {
        if (function_exists('set_time_limit')) {
            set_time_limit(120);
        }
        $soap = new \SoapClient($cfg['wsdl'], ['trace' => true, 'location' => $cfg['url'], 'cache_wsdl' => WSDL_CACHE_NONE, 'connection_timeout' => 10, 'stream_context' => stream_context_create(['http' => ['follow_location' => 0, 'timeout' => 90]])]);
        $auth = ['pn_firmar_emisor' => 'SI', 'pn_retornar_pdf' => 'SI'];
        foreach (['usuario', 'clave', 'cliente', 'contrato'] as $k) {
            $auth['pn_'.$k] = $cfg[$k];
        }
        $req = ['Autenticacion' => $auth, 'Documento' => new \SoapVar('<Documento><![CDATA['.$xml.']]></Documento>', XSD_ANYXML)];
        try {
            $r = $soap->__soapCall('AnulacionDocumento', [$req]);
        } catch (\SoapFault $e) {
            $raw = $soap->__getLastResponse();
            if (! $raw || stripos($raw, '<!DOCTYPE') !== false) {
                throw $e;
            }
            $d = simplexml_load_string($raw, options: LIBXML_NONET);
            $b = $d === false ? null : ($d->xpath('//*[local-name()="Body"]/*[local-name()="AnulacionDocumentoResponse"]')[0] ?? null);
            if ($b === null) {
                throw $e;
            }
            $r = new \stdClass;
            foreach (['ResultadoAnulacion', 'AnulacionCertificada', 'RepresentacionGrafica', 'EstadoDocumento'] as $k) {
                $r->$k = (string) ($b->xpath('./*[local-name()="'.$k.'"]')[0] ?? '');
            }
        }
        if (! str_contains($r->AnulacionCertificada ?? '', '<') && preg_match('~<[\w.-]*:?AnulacionCertificada\b[^>]*>\s*(<[\w.-]*:?GTAnulacionDocumento\b.*?</[\w.-]*:?GTAnulacionDocumento>)\s*</[\w.-]*:?AnulacionCertificada>~s', $soap->__getLastResponse(), $m)) {
            $r->AnulacionCertificada = $m[1];
        }

        return $r;
    }
}
