<?php

namespace App;

use App\Models\Venta;

class EntornoFel
{
    public static function real(): bool
    {
        return config('tekra_demo.ambiente') === 'produccion' && app()->environment(['production', 'testing']) && config('tekra.habilitado') === true;
    }

    public static function sandbox(): bool
    {
        return app()->environment(['local', 'testing']) && in_array(config('tekra_demo.ambiente'), ['desarrollo', 'sandbox'], true);
    }

    public static function origen(): string
    {
        return self::real() ? 'produccion' : (self::sandbox() ? 'sandbox' : 'inactivo');
    }

    public static function coincide(Venta $v): bool
    {
        return (self::sandbox() || self::real()) && ($v->fel_origen ?? 'sandbox') === self::origen();
    }

    public static function conexion(): array
    {
        if (self::sandbox()) {
            $c = config('tekra_demo');
            Libro::validar($c['url'] === TekraDemo::URL && $c['wsdl'] === TekraDemo::URL.'?wsdl', 'Verifica las URL de Tekra.');
        } else {
            Libro::validar(self::real(), 'La conexión FEL está desactivada.');
            $c = config('tekra');
            $url = (string) $c['url'];
            $partes = parse_url($url);
            $host = strtolower($partes['host'] ?? '');
            Libro::validar(($partes['scheme'] ?? '') === 'https' && str_ends_with($host, '.tekra.com.gt') && ! str_contains($host, '.desa.') && ! isset($partes['user']) && ! isset($partes['query']) && ! isset($partes['fragment']) && $c['wsdl'] === $url.'?wsdl', 'Revisa la dirección HTTPS de certificación y el WSDL de Tekra.');
            Libro::validar(! config('app.debug') && $c['nit'] !== '107346834', 'Revisa el emisor y desactiva la depuración.');
        }
        Libro::validar(! collect($c)->contains(fn ($v) => blank($v)) && filter_var($c['ip'], FILTER_VALIDATE_IP), 'Completa las credenciales y la configuración del emisor.');

        return $c;
    }

    public static function validarEmisor(string $xml, array $cfg): void
    {
        if (! self::real()) {
            return;
        }
        $doc = simplexml_load_string($xml, options: LIBXML_NONET);
        $emisor = $doc->xpath('//*[local-name()="DatosEmision"]/*[local-name()="Emisor"]')[0] ?? null;
        Libro::validar($emisor !== null && Nit::normalizar((string) $emisor->attributes()['NITEmisor']) === Nit::normalizar($cfg['nit']), 'El emisor no coincide con la configuración activa.');
    }
}
