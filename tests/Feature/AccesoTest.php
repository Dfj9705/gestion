<?php

namespace Tests\Feature;

use App\Filament\Resources\ListaRol;
use App\Filament\Resources\ListaUsuario;
use App\Filament\Resources\ListaVenta;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AccesoTest extends TestCase
{
    use RefreshDatabase;

    public function test_control()
    {
        $admin = User::factory()->create()->assignRole(1);
        $this->actingAs($admin);
        $this->get('/admin/usuarios')->assertOk();
        $this->get('/admin/roles')->assertOk();
        Livewire::test(ListaRol::class)->callTableAction('create', data: ['name' => 'Consulta', 'permisos' => ['ventas.ver']])->assertHasNoTableActionErrors();
        $rol = Role::whereName('Consulta')->firstOrFail();
        $data = ['name' => 'Prueba', 'email' => 'prueba@example.com', 'password' => 'localSoloTest123', 'password_confirmation' => 'localSoloTest123', 'activo' => true, 'roles_asignados' => [$rol->id]];
        Livewire::test(ListaUsuario::class)->callTableAction('create', data: $data)->assertHasNoTableActionErrors();
        $u = User::whereEmail($data['email'])->firstOrFail();
        $this->assertTrue(Hash::check($data['password'], $u->password));
        Livewire::test(ListaUsuario::class)->callTableAction('edit', $u, data: ['name' => 'Actualizado', 'email' => $u->email, 'roles_asignados' => [$rol->id], 'activo' => true, 'password' => '', 'password_confirmation' => ''])->assertHasNoTableActionErrors();
        $this->assertSame('Actualizado', $u->fresh()->name);
        $this->assertSame($u->password, $u->fresh()->password);
        Livewire::test(ListaRol::class)->assertTableActionHidden('delete', $rol)->assertTableActionHidden('edit', Role::find(1));
        $this->flushSession();
        $this->actingAs($u);
        $this->get('/admin/ventas')->assertOk();
        foreach (['/admin/usuarios', '/admin/roles', '/admin/reportes', '/reportes', '/admin/cuentas', '/admin/partidas', '/admin/clientes', '/admin/productos'] as $path) {
            $this->get($path)->assertForbidden();
        }
        Livewire::test(ListaVenta::class)->assertTableActionHidden('create');
        $u->update(['activo' => false]);
        $this->get('/admin/ventas')->assertForbidden();
    }
}
