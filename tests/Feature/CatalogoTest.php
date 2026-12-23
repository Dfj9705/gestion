<?php

namespace Tests\Feature;

use App\Filament\Resources\ListaProducto;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_clasificacion()
    {
        $this->actingAs(User::factory()->create(['role_id' => 3]));
        foreach (['Tipo', 'Categoria', 'Marca'] as $nombre) {
            $this->get('/admin/'.strtolower($nombre).'s')->assertOk();
            Livewire::test('App\\Filament\\Resources\\Lista'.$nombre)->callTableAction('create', data: ['nombre' => $nombre.' Demo'])->assertHasNoTableActionErrors();
        }
        Livewire::test(ListaProducto::class)->callTableAction('create', data: ['nombre' => 'Prueba clasificada', 'sku' => 'SKU1', 'precio' => 12, 'stock_minimo' => 7, 'tipo_id' => 1, 'categoria_id' => 1, 'marca_id' => 1])->assertHasNoTableActionErrors();
        $p = Producto::firstOrFail();
        $this->assertSame('Marca Demo', $p->marca->nombre);
        $this->assertEquals(7, $p->stock_minimo);
        $this->get('/admin/productos/'.$p->id)->assertOk()->assertSee('Categoria Demo')->assertSee('Tipo Demo');
        $this->flushSession();
        $this->actingAs(User::factory()->create(['role_id' => 2]));
        $this->get('/admin/tipos')->assertForbidden();
    }
}
