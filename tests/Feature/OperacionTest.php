<?php

namespace Tests\Feature;

use App\Filament\Resources\ListaVenta;
use App\Libro;
use App\Models\Apunte;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Tekra;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class OperacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_ciclo()
    {
        $this->withoutExceptionHandling()->actingAs(User::factory()->create(['role_id' => 1]));
        $p = Producto::create(['nombre' => 'A & B', 'sku' => 'T', 'precio' => 11200]);
        $c = Cliente::create(['nombre' => 'Cliente', 'nit' => 'CF', 'direccion' => 'Ciudad']);
        Libro::mover($p->id, 5, 'Compra', 50);
        $d = ['cliente_id' => $c->id, 'items' => [['producto_id' => $p->id, 'cantidad' => 2]], 'abono' => 24, 'cuenta_id' => 1];
        $v = Libro::vender($d);
        $this->assertEquals(20000, $v->saldo);
        $this->assertEquals(2400, $v->iva);
        $this->assertEquals(15000, $p->fresh()->valor);
        try {
            Libro::vender(array_merge($d, ['abono' => 500]));
            $this->fail();
        } catch (ValidationException) {
        }
        $this->assertEquals(3, $p->fresh()->stock);
        $this->assertEquals(1, Venta::count());
        Libro::cobrar($v->id, ['cuenta_id' => 1, 'abono' => 200]);
        $this->assertEquals(0, $v->fresh()->saldo);
        $this->assertEquals(Apunte::sum('debe'), Apunte::sum('haber'));
        config(['tekra.url' => null]);
        app(Tekra::class)->emitir($v);
        $this->assertStringContainsString('224.000000', $v->fresh()->xml);
        foreach (['clientes', 'productos', 'ventas', 'cuentas', 'partidas'] as $slug) {
            $this->get('/admin/'.$slug)->assertOk();
            $this->get('/admin/'.$slug.'/1')->assertOk();
        }
        Repeater::fake();
        Livewire::test(ListaVenta::class)->callTableAction('create', data: $d)->assertHasNoTableActionErrors();
        $this->assertEquals(2, Venta::count());
        $this->get('/admin/comprobante/1')->assertOk();
        foreach (['Balance general', 'Resultados', 'Comprobación', 'Diario', 'Mayor', 'Caja', 'Bancos', 'Flujo de efectivo', 'Cambios en patrimonio'] as $r) {
            $this->get('/admin/reportes?tipo='.urlencode($r))->assertOk();
        }
    }
}
