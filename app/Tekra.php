<?php

namespace App;

use App\Models\Venta;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

class Tekra
{
    public function emitir(Venta $v)
    {
        $e = config('tekra');
        $url = $e['url'];
        if ($url) {
            Libro::validar(! in_array(null, $e, true) && ! in_array('', $e, true) && preg_match('~^https://apicertificacion\.desa\.tekra\.com\.gt(:\d+)?/certificacion/servicio\.php$~D', $url), 'Revisa el emisor y la URL HTTPS de Tekra.');
        } else {
            foreach ($e as $k => $x) {
                $e[$k] = $x ?: match ($k) {
                    'nit' => '0','postal' => '01001','establecimiento' => '1',default => 'DEMO'
                };
            }
        }
        $xml = trim(view('fact', ['e' => $e, 'v' => $v, 'fmt' => fn ($n) => number_format($n / 1000000, 6, '.', '')])->render());
        Libro::validar((bool) simplexml_load_string($xml), 'XML inválido.');
        $ok = Venta::whereKey($v->id)->whereIn('estado', ['Pendiente', 'XML local'])->update(['xml' => $xml, 'estado' => $url ? 'En revisión' : 'XML local']);
        if (! $ok || ! $url) {
            return;
        }
        try {
            $auth = ['pn_id_origen' => 'Gestion', 'pn_ip_origen' => $e['ip'], 'pn_validar_identificador' => 'SI', 'pn_firmar_emisor' => 'SI'];
            foreach (['usuario', 'clave', 'cliente', 'contrato'] as $k) {
                $auth['pn_'.$k] = $e[$k];
            }
            $soap = new \SoapClient($url.'?wsdl', ['location' => $url, 'connection_timeout' => 10, 'cache_wsdl' => WSDL_CACHE_NONE]);
            $res = $soap->__soapCall('CertificacionDocumento', [['Autenticacion' => $auth, 'Documento' => new \SoapVar('<Documento><![CDATA['.$xml.']]></Documento>', XSD_ANYXML)]]);
            $json = json_decode($res->ResultadoCertificacion, true, 512, JSON_THROW_ON_ERROR);
            if (! in_array($json['error'] ?? null, [0, '0'], true)) {
                throw new \RuntimeException;
            }
            $doc = $res->DocumentoCertificado;
            $signed = is_string($doc) ? $doc : $doc->any;
            $uuid = (string) (simplexml_load_string($signed, options: LIBXML_NONET)->xpath('//*[local-name()="NumeroAutorizacion"]')[0] ?? '');
            if (! Str::isUuid($uuid)) {
                throw new \RuntimeException;
            }
            $v->update(['uuid' => $uuid, 'xml' => $signed, 'estado' => 'Certificada']);
        } catch (\Throwable) {
            Notification::make()->danger()->title('Verifica el identificador con Tekra antes de reintentar.')->persistent()->send();
        }
    }
}
