<?php

namespace Tests\Feature;

use App\Filament\Widgets\Bancos;
use App\Filament\Widgets\Existencias;
use App\Filament\Widgets\PorCobrar;
use App\Filament\Widgets\VentasHoy;
use App\Libro;
use App\Models\Cliente;
use App\Models\Cuenta;
use App\Models\Producto;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TableroTest extends TestCase
{
    use RefreshDatabase;

    public function test_importes_y_limites()
    {
        $this->actingAs(User::factory()->create()->assignRole(1));
        $this->get('/admin')->assertOk()->assertSee('Sin ventas registradas hoy.')->assertSee('No hay cobros pendientes.');
        $p = Producto::create(['sku' => 'P1', 'nombre' => 'Prueba baja', 'precio' => 11200, 'stock_minimo' => 3]);
        Producto::create(['sku' => 'P2', 'nombre' => 'Suficiente', 'stock' => 5, 'stock_minimo' => 4, 'precio' => 100]);
        Producto::create(['sku' => 'P3', 'nombre' => 'Sin existencias', 'precio' => 100]);
        $c = Cliente::create(['nombre' => 'Cliente', 'nit' => 'CF', 'direccion' => 'Ciudad']);
        Libro::mover($p->id, 6, 'Compra', 50);
        $d = ['cliente_id' => $c->id, 'items' => [['producto_id' => $p->id, 'cantidad' => 1]], 'abono' => 12, 'cuenta_id' => 1];
        $v = Libro::vender($d);
        $v->update(['created_at' => today()->subDay()->endOfDay()]);
        $d['items'][0]['cantidad'] = 2;
        Libro::vender($d);
        Cuenta::create(['tipo' => 'Banco', 'nombre' => 'Banco A', 'codigo' => '101']);
        Cuenta::create(['tipo' => 'Banco', 'nombre' => 'Banco B', 'codigo' => '102']);
        Libro::asiento('Depósito', [['101', 18000], ['100', -18000]]);
        Libro::asiento('Traslado', [['102', 4300], ['101', -4300]]);
        Livewire::test(VentasHoy::class)->assertSee('Q 224.00')->assertDontSee('Q 112.00');
        Livewire::test(PorCobrar::class)->assertSee('Q 312.00');
        Livewire::test(Bancos::class)->assertSee('Q 180.00')->assertSee('Q 137.00')->assertSee('Q 43.00');
        Livewire::test(Existencias::class)->assertSee('2 productos')->assertSee('Prueba baja')->assertSee('Sin existencias')->assertDontSee('Suficiente');
        $this->get('/admin/productos?tableFilters[bajo][isActive]=1')->assertOk()->assertSee('Prueba baja')->assertDontSee('Suficiente');
    }

    public function test_visibilidad()
    {
        $titulos = ['Ventas del día', 'Cuentas por cobrar', 'Saldos de bancos', 'Inventario bajo'];
        $custom = Role::guardarRol(['name' => 'Solo clientes', 'permisos' => ['clientes.ver']]);
        foreach ([1 => [0, 1, 2, 3], 2 => [0, 1], 3 => [3], 4 => [0, 1, 2], $custom->id => []] as $id => $visibles) {
            $this->flushSession();
            $this->actingAs(User::factory()->create()->assignRole($id));
            $res = $this->get('/admin')->assertOk();
            foreach ($titulos as $i => $t) {
                in_array($i, $visibles) ? $res->assertSee($t) : $res->assertDontSee($t);
            }
        }
        Livewire::test(Bancos::class)->assertForbidden();
        Livewire::test(VentasHoy::class)->assertForbidden();
    }
}
