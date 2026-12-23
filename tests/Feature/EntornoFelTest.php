<?php

namespace Tests\Feature;

use App\AnularVenta;
use App\CertificarVenta;
use App\EntornoFel;
use App\Models\User;
use App\Models\Venta;
use App\TekraDemo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EntornoFelTest extends TestCase
{
    use RefreshDatabase;

    public function test_produccion_separada()
    {
        $this->actingAs(User::factory()->create(['role_id' => 1]));
        config(['app.debug' => false, 'tekra_demo.ambiente' => 'produccion', 'tekra.habilitado' => false]);
        $this->assertFalse(CertificarVenta::permitido());
        $this->assertFalse(TekraDemo::permitido());
        $cfg = array_fill_keys(array_keys(config('tekra')), 'info');
        $cfg['habilitado'] = true;
        $cfg['ip'] = '127.0.0.1';
        $cfg['url'] = 'https://ejemplo.tekra.com.gt/servicio.php';
        $cfg['wsdl'] = $cfg['url'].'?wsdl';
        $cfg['nit'] = '1234567';
        config(['tekra' => $cfg]);
        $this->assertTrue(CertificarVenta::permitido());
        $this->assertFalse(TekraDemo::permitido());
        $this->assertSame('1234567', EntornoFel::conexion()['nit']);
        $venta = new Venta(['uuid' => '12345678-1234-4234-8234-123456789abc', 'xml' => '<test/>', 'estado' => 'Certificada', 'fel_origen' => 'sandbox']);
        $this->assertFalse(AnularVenta::disponible($venta));
        $venta->fel_origen = 'produccion';
        $this->assertTrue(AnularVenta::disponible($venta));
        config(['tekra.url' => TekraDemo::URL, 'tekra.wsdl' => TekraDemo::URL.'?wsdl']);
        $this->expectException(ValidationException::class);
        EntornoFel::conexion();
    }
}
