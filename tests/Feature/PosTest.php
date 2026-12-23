<?php

namespace Tests\Feature;

use App\Filament\Pages\PuntoVenta;
use App\Filament\Resources\ListaProducto;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\Role;
use App\Models\Tipo;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PosTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos()
    {
        $this->actingAs(User::factory()->create(['role_id' => 2]));
        $this->withoutExceptionHandling();
        $c = Cliente::create(['nombre' => 'Cliente mostrador', 'nit' => 'CF', 'direccion' => 'Ciudad']);
        foreach ([Marca::class, Tipo::class, Categoria::class] as $m) {
            $m::create(['nombre' => 'Uno']);
        }
        $p = Producto::create(['sku' => 'REF1', 'nombre' => 'Camisa', 'stock' => 2, 'valor' => 2000, 'precio' => 11200, 'precio_web' => 15500, 'tipo_id' => 1, 'categoria_id' => 1, 'marca_id' => 1]);
        Producto::create(['sku' => 'REF2', 'nombre' => 'Pantalon', 'stock' => 0, 'precio' => 3000]);
        $this->get('/admin/pos')->assertOk()->assertSee('Camisa')->assertSee('Agotado');
        $pos = Livewire::test(PuntoVenta::class)->assertSee('Q 112.00')->assertDontSee('Q 155.00');
        foreach (['tipo', 'marca', 'categoria'] as $key) {
            $pos->set($key, '1')->assertDontSee('Pantalon')->assertSee('Camisa')->set($key, '');
        }
        $pos->set('buscar', 'REF1')->assertDontSee('Pantalon')->call('agregar', 1)->call('agregar', 1)->call('agregar', 1)->assertSee('Q 224.00')->assertSet('carrito.1.cantidad', 2)
            ->call('restar', 1)->call('cantidad', 1, '2')->assertSet('carrito.1.cantidad', 2)->call('cantidad', 1, '1')->assertSet('carrito.1.cantidad', 1)->set('buscar', 'REF2')->assertSee('Camisa')->call('limpiar')
            ->set('cliente.cliente_id', $c->id)->call('completar')->call('vender')->assertHasNoErrors()->assertSet('carrito', [])->assertSee('Ver comprobante');
        $this->assertEquals(1, $p->fresh()->stock);
        $this->assertEquals(0, Venta::first()->saldo);
        $pos->call('agregar', 1)->set('cliente.cliente_id', $c->id);
        $p->update(['precio' => 8000]);
        $pos->call('vender')->assertHasErrors('data');
        $this->assertEquals(1, Venta::count());
    }

    public function test_permisos()
    {
        $this->actingAs(User::factory()->create(['role_id' => 3]));
        $this->get('/admin/pos')->assertForbidden();
        $this->flushSession();
        $rol = Role::create(['nombre' => 'Pedido', 'permisos' => ['ventas.crear']]);
        $this->actingAs(User::factory()->create(['role_id' => $rol->id]));
        $this->get('/admin/pos')->assertOk()->assertDontSee('Cobrar total');
    }

    public function test_imagen_y_tienda()
    {
        $this->actingAs(User::factory()->create(['role_id' => 1]));
        $foto = UploadedFile::fake()->image('prueba.png', 64, 64);
        Livewire::test(ListaProducto::class)->callTableAction('create', data: ['nombre' => 'Ejemplo', 'sku' => 'PR1', 'precio' => 70, 'precio_web' => '88.50', 'imagen' => $foto, 'visible_web' => true, 'slug' => 'producto-ejemplo', 'peso_gramos' => 150])->assertHasNoTableActionErrors();
        $p = Producto::firstOrFail();
        $this->assertEquals(8850, $p->precio_web);
        $this->assertNotEmpty($p->imagen);
        try {
            $this->assertTrue($p->visible_web);
            $this->get('/admin/pos')->assertOk()->assertSee('fotos-productos')->assertSee('Q 70.00');
            $this->get($p->foto())->assertOk();
            $this->get('/fotos-productos/'.$p->imagen)->assertForbidden();
        } finally {
            Storage::disk('fotos')->delete($p->imagen);
        }
    }
}
