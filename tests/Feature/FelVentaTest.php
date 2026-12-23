<?php

namespace Tests\Feature;

use App\CertificarVenta;
use App\CodigoFactura;
use App\Filament\Resources\ListaVenta;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Mpdf\QrCode\Output\Png;
use Mpdf\QrCode\QrCode;
use Tests\TestCase;

class FelVentaTest extends TestCase
{
    use RefreshDatabase;

    private function preparar()
    {
        config(['tekra_demo' => ['url' => CertificarVenta::URL, 'wsdl' => CertificarVenta::URL.'?wsdl', 'ip' => '127.0.0.1', 'ambiente' => 'desarrollo', 'usuario' => 'test', 'clave' => 'test', 'cliente' => 1, 'contrato' => 2]]);
        $this->actingAs(User::factory()->create(['role_id' => 1]));
        $c = Cliente::create(['nombre' => 'PRIVADO', 'nit' => '12345', 'direccion' => 'PRIVADA']);
        $p = Producto::create(['nombre' => 'Prueba & muestra', 'sku' => 'FEL', 'precio' => 11200]);
        $v = $c->ventas()->create(['receptor' => $c->only('nombre', 'nit', 'direccion'), 'total' => 22400, 'saldo' => 22400, 'iva' => 2400, 'estado' => 'XML local', 'xml' => '<local/>']);
        $v->detalles()->create(['producto_id' => $p->id, 'descripcion' => $p->nombre, 'cantidad' => 2, 'precio' => 11200, 'importe' => 22400]);
        $mock = new class extends CertificarVenta
        {
            public $solicitud;

            public $calls = 0;

            public $mode = 'ok';

            protected function enviar(array $cfg, array $request): object
            {
                $this->calls++;
                $this->solicitud = $request;
                if ($this->mode === 'timeout') {
                    throw new \RuntimeException;
                }
                if ($this->mode === 'rejected') {
                    return (object) ['ResultadoCertificacion' => '{"error":1}'];
                }
                $uuid = '12345678-1234-4234-8234-123456789abc';
                $xml = (string) simplexml_load_string($request['Documento']->enc_value);
                $xml = str_replace('</dte:DTE>', "<dte:Certificacion><dte:NumeroAutorizacion>$uuid</dte:NumeroAutorizacion></dte:Certificacion></dte:DTE>", $xml);

                return (object) ['ResultadoCertificacion' => '{"error":0}', 'DocumentoCertificado' => $xml, 'NumeroAutorizacion' => $uuid, 'CodigoQR' => base64_encode((new Png)->output(new QrCode('FEL-'.$uuid), 240, [255, 255, 255], [0, 0, 0])), 'RepresentacionGrafica' => $this->mode === 'sinpdf' ? '' : base64_encode("%PDF-1.4\n%%EOF")];
            }
        };
        app()->instance(CertificarVenta::class, $mock);

        return [$v, $mock];
    }

    public function test_comprobante_emite_una_vez_y_ofrece_termica(): void
    {
        [$v, $mock] = $this->preparar();
        $this->get("/factura/$v->id/termica")->assertNotFound();
        Livewire::test(\App\Filament\Pages\Comprobante::class, ['venta' => $v->id])
            ->assertActionVisible('emitir')->assertActionHidden('termica')
            ->callAction('emitir')->assertHasNoActionErrors()
            ->assertActionHidden('emitir')->assertActionVisible('termica');
        $this->assertSame(1, $mock->calls);
        $this->get("/factura/$v->id/termica")->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_comprobante_restringe_emision_y_lectura(): void
    {
        [$v, $mock] = $this->preparar();
        $usuario = auth()->user();
        $rol = \App\Models\Role::create(['nombre' => 'Consulta de comprobantes', 'permisos' => ['ventas.ver']]);
        $usuario->update(['role_id' => $rol->id]);
        $usuario->refresh();
        Livewire::test(\App\Filament\Pages\Comprobante::class, ['venta' => $v->id])
            ->assertActionHidden('emitir');
        $this->assertSame(0, $mock->calls);
        $rol->update(['permisos' => []]);
        $usuario->refresh();
        $this->get("/factura/$v->id/termica")->assertForbidden();
    }

    public function test_fel()
    {
        [$v,$mock] = $this->preparar();
        Livewire::test(ListaVenta::class)->callTableAction('FEL', $v)->assertHasNoTableActionErrors();
        $v->refresh();
        $this->assertTrue((bool) $v->fel_pdf);
        $this->assertNull($v->fel_aviso);
        $this->assertSame('sandbox', $v->fel_origen);
        $this->assertNotEmpty($v->fel_qr);
        $this->assertSame(base64_decode($v->fel_qr), CodigoFactura::png($v));
        $this->assertSame('SI', $mock->solicitud['Autenticacion']['pn_retornar_pdf']);
        $this->assertStringContainsString('NombreReceptor="PRIVADO"', $v->xml);
        $this->assertStringContainsString('>PRIVADA<', $v->xml);
        $this->assertStringContainsString('IDReceptor="12345"', $v->xml);
        $this->assertStringContainsString('224.000000', $v->xml);
        $this->assertStringContainsString('Prueba &amp; muestra', $v->xml);
        $mock->certificar($v);
        $this->assertSame(1, $mock->calls);
        $this->get('/admin/ventas/1')->assertOk()->assertSee('Descargar PDF');
        $this->get('/admin/comprobante/1')->assertOk()->assertSee('Descargar XML certificado');
        $this->get('/pdf/1')->assertOk()->assertDownload("Tekra-$v->uuid.pdf")->assertContent("%PDF-1.4\n%%EOF");
        $this->get('/xml/1')->assertOk()->assertDownload("FEL-$v->uuid.xml")->assertContent($v->xml);
        $this->get('/pdf/1?ver=1')->assertOk()->assertHeader('Content-Disposition', 'inline; filename="Tekra-'.$v->uuid.'.pdf"')->assertContent("%PDF-1.4\n%%EOF");
        $pdf = $this->get('/factura/1?descargar=1')->assertOk()->assertDownload("Factura-$v->uuid.pdf");
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertGreaterThan(5000, strlen($pdf->getContent()));
        $this->flushSession();
        $this->actingAs(User::factory()->create(['role_id' => 3]));
        $this->get('/factura/1')->assertForbidden();
        $this->get('/pdf/1')->assertForbidden();
        $this->get('/xml/1')->assertForbidden();
    }

    public function test_consumidor_final_y_nit_vacio()
    {
        [$v,$mock] = $this->preparar();
        $v->receptor = ['nit' => 'C/F', 'nombre' => 'Consumidor final', 'direccion' => 'Ciudad'];
        $this->assertStringContainsString('IDReceptor="CF"', $mock->factura($v, 'test'));
        $v->receptor = ['nit' => '', 'nombre' => 'Sin documento', 'direccion' => 'Ciudad'];
        $this->expectException(ValidationException::class);
        $mock->factura($v, 'test');
    }

    public function test_nombre_y_direccion()
    {
        [$v,$mock] = $this->preparar();
        $v->receptor = ['nit' => '1234567-k', 'nombre' => 'Ríos & Díaz', 'direccion' => 'Avenida 1 <local 3>'];
        $xml = $mock->factura($v, 'test');
        $this->assertStringContainsString('IDReceptor="1234567K"', $xml);
        $this->assertStringContainsString('Ríos &amp; Díaz', $xml);
        $this->assertStringContainsString('Avenida 1 &lt;local 3&gt;', $xml);
    }

    public function test_incierto()
    {
        [$v,$mock] = $this->preparar();
        $mock->mode = 'timeout';
        $mock->certificar($v);
        $mock->certificar($v);
        $this->assertSame(1, $mock->calls);
        $this->assertSame('En revisión', $v->fresh()->estado);
        $this->get('/pdf/1')->assertNotFound();
    }

    public function test_rechazo_y_pdf_ausente()
    {
        [$v,$mock] = $this->preparar();
        $mock->mode = 'rejected';
        $mock->certificar($v);
        $this->assertSame('Rechazada', $v->fresh()->estado);
        $mock->mode = 'sinpdf';
        $mock->certificar($v);
        $mock->certificar($v);
        $this->assertSame(2, $mock->calls);
        $this->assertSame('Certificada', $v->fresh()->estado);
        $this->get('/pdf/1')->assertNotFound();
        $this->get('/xml/1')->assertOk();
    }
}
