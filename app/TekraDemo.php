<?php

namespace App;

use Filament\Notifications\Notification;
use Illuminate\Support\Str;

class TekraDemo
{
    public const URL = 'http://apicertificacion.desa.tekra.com.gt:8080/certificacion/servicio.php';

    public static function permitido(): bool
    {
        return app()->environment(['local', 'testing']) && config('tekra_demo.ambiente') === 'desarrollo' && auth()->user()?->permite('ventas.fel');
    }

    protected function enviar(array $cfg, array $request): object
    {
        if (function_exists('set_time_limit')) {
            set_time_limit(120);
        }
        $soap = new \SoapClient($cfg['wsdl'], ['trace' => true, 'location' => $cfg['url'], 'cache_wsdl' => WSDL_CACHE_NONE, 'connection_timeout' => 10, 'stream_context' => stream_context_create(['http' => ['follow_location' => 0, 'max_redirects' => 0, 'timeout' => 90]])]);

        try {
            $res = $soap->__soapCall('CertificacionDocumento', [$request]);
        } catch (\SoapFault $fault) {
            // El WSDL declara texto, pero la versión 1.3 también documenta XML anidado.
            // Recuperar la respuesta ya recibida, sin repetir el envío.
            $raw = $soap->__getLastResponse();
            if (! $raw || stripos($raw, '<!DOCTYPE') !== false) {
                throw $fault;
            }
            $doc = simplexml_load_string($raw, options: LIBXML_NONET);
            $body = $doc !== false ? ($doc->xpath('//*[local-name()="Body"]/*[local-name()="CertificacionDocumentoResponse"]')[0] ?? null) : null;
            if ($body === null) {
                throw $fault;
            }
            $res = new \stdClass;
            foreach (['ResultadoCertificacion', 'DocumentoCertificado', 'RepresentacionGrafica', 'NumeroAutorizacion'] as $key) {
                $res->$key = (string) ($body->xpath('./*[local-name()="'.$key.'"]')[0] ?? '');
            }
        }
        // El servicio puede devolver el DTE como nodo hijo en vez de texto SOAP.
        if (! str_contains((string) ($res->DocumentoCertificado ?? ''), '<')) {
            $raw = $soap->__getLastResponse();
            if (preg_match('~<(?:[\w.-]+:)?DocumentoCertificado\b[^>]*>\s*(<(?:(?:[\w.-]+:)?GTDocumento)\b.*?</(?:[\w.-]+:)?GTDocumento>)\s*</(?:[\w.-]+:)?DocumentoCertificado>~s', $raw, $m)) {
                $res->DocumentoCertificado = $m[1];
            }
        }

        return $res;
    }

    public function probar(): void
    {
        abort_unless(self::permitido(), 403);
        $c = config('tekra_demo');
        if ($c['url'] !== self::URL || $c['wsdl'] !== self::URL.'?wsdl' || collect($c)->contains(fn ($v) => blank($v)) || ! filter_var($c['ip'], FILTER_VALIDATE_IP)) {
            Notification::make()->danger()->title('Revisa la configuración de Tekra.')->send();

            return;
        }
        $id = 'DEMO'.strtoupper(Str::random(16));
        $xml = trim(str_replace(['__FECHA__', '__FOLIO__'], [now()->toIso8601String(), $id], file_get_contents(resource_path('tekra/factura-demo.xml'))));
        $xml = preg_replace('/^<\?xml[^>]*>\s*/', '', $xml);
        $auth = ['pn_id_origen' => 'Gestion Demo', 'pn_ip_origen' => $c['ip'], 'pn_firmar_emisor' => 'SI', 'pn_validar_identificador' => 'SI', 'pn_retornar_pdf' => 'NO'];
        foreach (['usuario', 'clave', 'cliente', 'contrato'] as $k) {
            $auth['pn_'.$k] = $c[$k];
        }
        try {
            $res = $this->enviar($c, ['Autenticacion' => $auth, 'Documento' => new \SoapVar('<Documento><![CDATA['.$xml.']]></Documento>', XSD_ANYXML)]);
            $info = json_decode($res->ResultadoCertificacion, true, 512, JSON_THROW_ON_ERROR);
            if (! in_array($info['error'] ?? null, [0, '0'], true)) {
                $err = (int) ($info['error'] ?? -1);
                Notification::make()->warning()->title("Tekra rechazó la prueba (código $err)")->body("Referencia $id. Comprueba las credenciales y la IP configurada.")->persistent()->send();

                return;
            }
            $uuid = trim((string) ($res->NumeroAutorizacion ?? ''));
            if (! Str::isUuid($uuid)) {
                $signed = $res->DocumentoCertificado;
                $doc = simplexml_load_string(is_string($signed) ? $signed : $signed->any, options: LIBXML_NONET);
                $uuid = trim((string) ($doc->xpath('//*[local-name()="NumeroAutorizacion"]')[0] ?? ''));
            }
            if (! Str::isUuid($uuid)) {
                throw new \RuntimeException;
            }
            Notification::make()->success()->title('Prueba de Tekra certificada')->body("UUID $uuid · Referencia $id")->persistent()->send();
        } catch (\Throwable) {
            Notification::make()->danger()->title('No se pudo confirmar la certificación de prueba')->body("Verifica la referencia $id con Tekra antes de repetir la prueba.")->persistent()->send();
        }
    }
}
