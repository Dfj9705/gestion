<?php

namespace Tests\Feature;

use App\Models\User;
use App\TekraDemo;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TekraDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo()
    {
        config(['tekra_demo' => ['ambiente' => 'desarrollo', 'url' => TekraDemo::URL, 'wsdl' => TekraDemo::URL.'?wsdl', 'usuario' => 'test', 'clave' => 'test', 'cliente' => 1, 'contrato' => 2, 'ip' => '127.0.0.1']]);
        $this->actingAs(User::factory()->create(['role_id' => 2]));
        $this->assertFalse(TekraDemo::permitido());
        $this->actingAs(User::factory()->create(['role_id' => 1]));
        $this->get('/admin/ventas')->assertOk()->assertSee('Probar Tekra');
        $demo = new class extends TekraDemo
        {
            public array $req = [];

            protected function enviar(array $cfg, array $request): object
            {
                $this->req = $request;

                return (object) ['ResultadoCertificacion' => '{"error":0}', 'NumeroAutorizacion' => '15c61866-d2c9-4f6b-accf-5a33ef770fa4'];
            }
        };
        $demo->probar();
        $xml = (string) simplexml_load_string($demo->req['Documento']->enc_value);
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString('IDReceptor="CF"', $xml);
        $this->assertStringNotContainsString('__FOLIO__', $xml);
        $this->assertDatabaseCount('ventas', 0);
        Notification::assertNotified('Prueba de Tekra certificada');
    }
}
