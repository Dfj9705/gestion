<?php

namespace Tests\Feature;

use App\AnularVenta;
use App\CertificarVenta;
use App\Filament\Resources\ListaVenta;
use App\Libro;
use App\Models\Apunte;
use App\Models\Cliente;
use App\Models\Cuenta;
use App\Models\Movimiento;
use App\Models\Partida;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AnulacionTest extends TestCase
{
    use RefreshDatabase;

    private function preparar()
    {
        config(['tekra_demo' => ['url' => CertificarVenta::URL, 'wsdl' => CertificarVenta::URL.'?wsdl', 'ip' => '127.0.0.1', 'ambiente' => 'desarrollo', 'usuario' => 'test', 'clave' => 'test', 'cliente' => 1, 'contrato' => 2]]);
        $this->actingAs(User::factory()->create(['role_id' => 1]));
        $c = Cliente::create(['nombre' => 'Ejemplo', 'nit' => 'CF', 'direccion' => 'Ciudad']);
        $p = Producto::create(['nombre' => 'Prueba', 'sku' => 'P1', 'precio' => 11200]);
        Libro::mover($p->id, 4, 'Compra', 10);
        $b = Cuenta::create(['codigo' => '101', 'tipo' => 'Banco', 'nombre' => 'Banco']);
        $v = Libro::vender(['cliente_id' => $c->id, 'items' => [['producto_id' => $p->id, 'cantidad' => 2]], 'abono' => 24, 'cuenta_id' => 1]);
        $uuid = '12345678-1234-4234-8234-123456789abc';
        $xml = app(CertificarVenta::class)->factura($v, 'TEST');
        $xml = str_replace('</dte:DTE>', "<dte:Certificacion><dte:NumeroAutorizacion>$uuid</dte:NumeroAutorizacion></dte:Certificacion></dte:DTE>", $xml);
        $v->update(['estado' => 'Certificada', 'uuid' => $uuid, 'xml' => $xml, 'receptor' => ['nombre' => 'Cliente', 'nit' => '12345', 'direccion' => 'Ciudad']]);
        Movimiento::whereNotNull('venta_id')->update(['venta_id' => null]);
        Partida::whereNotNull('venta_id')->update(['venta_id' => null]);
        Libro::cobrar($v->id, ['abono' => 50, 'cuenta_id' => $b->id]);
        Libro::mover($p->id, 2, 'Nuevo costo', 40);
        $mock = new class extends AnularVenta
        {
            public $modo = 'ok';

            public $veces = 0;

            public $xml;

            protected function enviar(array $cfg, string $xml): object
            {
                $this->veces++;
                $this->xml = $xml;
                if ($this->modo === 'timeout') {
                    throw new \RuntimeException;
                }
                if ($this->modo === 'error') {
                    return (object) ['ResultadoAnulacion' => '{"error":10}'];
                }
                if ($this->modo === 'otro') {
                    $xml = str_replace('12345678', '00000000', $xml);
                }

                $xml = str_replace('</dte:AnulacionDTE>', '<dte:Certificacion><dte:FechaHoraCertificacion>2026-12-23T12:00:00-06:00</dte:FechaHoraCertificacion></dte:Certificacion></dte:AnulacionDTE>', $xml);
                $this->xml = $xml;

                return (object) ['ResultadoAnulacion' => '{"error":0}', 'AnulacionCertificada' => $xml, 'RepresentacionGrafica' => base64_encode("%PDF-1.4\n%%EOF")];
            }
        };
        app()->instance(AnularVenta::class, $mock);

        return [$mock, $v, $p];
    }

    public function test_timeout_bloquea_cobros_y_reenvio()
    {
        [$s,$v,$p] = $this->preparar();
        $s->modo = 'timeout';
        $s->solicitar($v, 'Solicitud duplicada');
        $this->assertSame(Venta::REVISION, $v->fresh()->estado);
        $this->assertFalse(AnularVenta::disponible($v->fresh()));
        $this->assertSame(4, $p->fresh()->stock);
        $this->expectException(ValidationException::class);
        Libro::cobrar($v->id, ['abono' => 1, 'cuenta_id' => 1]);
    }

    public function test_kardex_inconsistente_no_envia()
    {
        [$s,$v] = $this->preparar();
        Movimiento::where('motivo', "Venta #$v->id")->update(['unidades' => -1]);
        try {
            $s->solicitar($v, 'Error de captura');
            $this->fail();
        } catch (ValidationException $e) {
            $this->assertSame(0, $s->veces);
        }
        $this->assertSame('Certificada', $v->fresh()->estado);
    }

    public function test_anular()
    {
        [$s,$v,$p] = $this->preparar();
        Livewire::test(ListaVenta::class)->callTableAction('anular', $v, data: ['motivo' => 'Error & duplicidad'])->assertHasNoTableActionErrors();
        $v->refresh();
        $p->refresh();
        $this->assertSame('Anulada', $v->estado);
        $this->assertStringContainsString('IDReceptor="CF"', $s->xml);
        $this->assertStringContainsString('Error &amp; duplicidad', $s->xml);
        $this->assertSame(0, $v->saldo);
        $this->assertSame(6, $p->stock);
        $this->assertSame(12000, $p->valor);
        $this->assertEquals(0, $v->pagos()->sum('importe'));
        $this->assertEquals(4, $v->pagos()->count());
        $this->assertEquals(4, Partida::whereNotNull('reversa_de')->count());
        foreach (Apunte::whereIn('partida_id', Partida::where('venta_id', $v->id)->select('id'))->get()->groupBy('cuenta_id') as $rows) {
            $this->assertEquals($rows->sum('haber'), $rows->sum('debe'));
        }
        $this->assertFalse(AnularVenta::disponible($v));
        $s->finalizar($v->id);
        $this->assertEquals(6, $p->fresh()->stock);
        $this->assertSame(1, $s->veces);
        $this->get('/anulacion/1/xml')->assertOk()->assertContent($s->xml);
        $pdf = $this->get('/anulacion/1/pdf?descargar=1')->assertOk()->assertDownload("Anulacion-pdf-$v->uuid.pdf");
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->get('/anulacion/1/original')->assertOk()->assertContent("%PDF-1.4\n%%EOF");
        $this->flushSession();
        $this->actingAs(User::factory()->create(['role_id' => 3]));
        $this->get('/anulacion/1/pdf')->assertForbidden();
        $this->flushSession();
        $this->actingAs(User::factory()->create(['role_id' => 1]));
        $this->get('/admin/ventas/1')->assertOk()->assertSee('Error & duplicidad');
        $this->get('/admin/comprobante/1')->assertOk()->assertSee('FACTURA ANULADA');
        $this->get('/admin')->assertOk()->assertSee('Sin ventas registradas hoy.');
        $this->expectException(ValidationException::class);
        Libro::cobrar(1, ['abono' => 1, 'cuenta_id' => 1]);
    }

    public function test_rechazo_incierto()
    {
        [$s,$v,$p] = $this->preparar();
        $s->modo = 'error';
        $s->solicitar($v, 'Error');
        $this->assertSame('Certificada', $v->fresh()->estado);
        $s->modo = 'otro';
        $s->solicitar($v, 'Error');
        $this->assertSame(Venta::REVISION, $v->fresh()->estado);
        $this->assertEquals(15000, $v->fresh()->saldo);
        $this->assertEquals(4, $p->fresh()->stock);
        $this->assertFalse($v->fresh()->admiteCobros());
        $this->assertSame(0, Partida::whereNotNull('reversa_de')->count());
        $this->expectException(ValidationException::class);
        $s->solicitar($v, 'Duplicada');
    }

    public function test_recuperacion()
    {
        [$s,$v,$p] = $this->preparar();
        $fallo = true;
        Movimiento::creating(function ($m) use (&$fallo) {
            if ($fallo && $m->reversa_de) {
                throw new \RuntimeException('Fallo simulado');
            }
        });
        $s->solicitar($v, 'Error');
        $this->assertSame(Venta::CONFIRMADA, $v->fresh()->estado);
        $this->assertEquals(4, $p->fresh()->stock);
        $fallo = false;
        $s->finalizar($v->id);
        $this->assertEquals(6, $p->fresh()->stock);
        $this->assertSame(1, $s->veces);
    }

    public function test_permiso_y_motivo()
    {
        [$s,$v] = $this->preparar();
        Livewire::test(ListaVenta::class)->callTableAction('anular', $v, data: ['motivo' => ''])->assertHasTableActionErrors(['motivo' => 'required']);
        $this->flushSession();
        $this->actingAs(User::factory()->create(['role_id' => 2]));
        Livewire::test(ListaVenta::class)->assertTableActionHidden('anular', $v);
        $this->assertSame(0, $s->veces);
        $this->expectException(HttpException::class);
        $s->solicitar($v, 'Error');
    }
}
