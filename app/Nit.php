<?php
namespace App;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class Nit
{
    public static function normalizar(string $valor): string
    {
        return strtoupper(str_replace(['-', ' '], '', trim($valor)));
    }

    public function consultar(string $valor): string
    {
        $nit = self::normalizar($valor);
        if (!preg_match('/^[0-9]{1,19}[0-9K]$/D', $nit)) {
            throw new RuntimeException('Ingresa un NIT numérico con dígito verificador. CF se registra manualmente.');
        }
        $cfg = config('consulta');
        if (collect($cfg)->contains(fn ($valor) => blank($valor))) {
            throw new RuntimeException('Falta configurar la consulta de NIT de Tekra.');
        }
        try {
            $res = Http::acceptJson()->connectTimeout(5)->timeout(15)->withoutRedirecting()
                ->post('https://apiseguimiento.tekra.com.gt/certificaciones/contribuyente/contribuyente_consulta', [
                    'autenticacion' => ['pn_usuario' => $cfg['usuario'], 'pn_clave' => $cfg['clave']],
                    'parametros' => ['pn_empresa' => 1, 'pn_cliente' => (int) $cfg['cliente'],
                        'pn_contrato' => (int) $cfg['contrato'], 'pn_nit' => $nit],
                ]);
        } catch (\Illuminate\Http\Client\ConnectionException) {
            throw new RuntimeException('Sin conexión con Tekra. Puedes ingresar el nombre manualmente.');
        }
        if (!$res->successful() || !in_array($res->json('resultado.0.error'), [0,'0'], true)) {
            throw new RuntimeException('Tekra no pudo validar el NIT. Revisa el número o el acceso al servicio.');
        }
        $datos = $res->json('datos.0');
        if (self::normalizar((string)($datos['nit'] ?? '')) !== $nit || blank($datos['nombre'] ?? null)) {
            throw new RuntimeException('No se recibió un nombre para este NIT.');
        }
        if (strtoupper(trim($datos['estado'] ?? '')) !== 'ACTIVO') {
            throw new RuntimeException('Tekra no confirmó que el NIT esté activo.');
        }
        return trim($datos['nombre']);
    }
}
