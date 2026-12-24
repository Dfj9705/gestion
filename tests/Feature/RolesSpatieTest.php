<?php

namespace Tests\Feature;

use App\Filament\Resources\ListaRol;
use App\Filament\Resources\ListaUsuario;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RolesSpatieTest extends TestCase
{
    use RefreshDatabase;

    public function test_roles_combinados_y_revocacion_en_el_panel(): void
    {
        $admin = User::factory()->create()->assignRole(1);
        $this->actingAs($admin);
        $this->assertTrue($admin->can('cuentas.conciliar'));
        $this->assertTrue($admin->can('cuentas.movimientos'));
        $rol = Role::guardarRol(['name' => 'Conciliador', 'permisos' => ['cuentas.conciliar']]);
        $u = User::factory()->create()->assignRole(2);
        $data = ['name' => $u->name, 'email' => $u->email, 'roles_asignados' => [2, $rol->id], 'activo' => true, 'password' => '', 'password_confirmation' => ''];
        Livewire::test(ListaUsuario::class)->callTableAction('edit', $u, data: $data)->assertHasNoTableActionErrors();
        $u->refresh();
        $this->assertCount(2, $u->roles);
        foreach (['ventas.crear', 'cuentas.ver', 'cuentas.conciliar'] as $p) {
            $this->assertTrue($u->can($p));
        }
        foreach (['cuentas.movimientos', 'roles.editar', 'usuarios.ver', 'ventas.anular'] as $p) {
            $this->assertFalse($u->permite($p));
        }
        Livewire::test(ListaRol::class)->callTableAction('edit', $rol, data: ['name' => 'Conciliador', 'permisos' => ['cuentas.ver']])->assertHasNoTableActionErrors();
        $this->assertFalse($u->fresh()->can('cuentas.conciliar'));
        $data['roles_asignados'] = [$rol->id];
        Livewire::test(ListaUsuario::class)->callTableAction('edit', $u, data: $data)->assertHasNoTableActionErrors();
        $this->assertFalse($u->fresh()->can('ventas.crear'));
        $u->update(['activo' => false]);
        $this->assertFalse($u->fresh()->can('cuentas.ver'));
    }

    public function test_no_hay_escalada_desde_roles_de_operacion(): void
    {
        $rol = Role::guardarRol(['name' => 'Rol básico', 'permisos' => ['roles.editar', 'usuarios.ver', 'ventas.ver']]);
        $u = User::factory()->create()->assignRole($rol);
        $this->assertSame(['ventas.ver'], $u->getAllPermissions()->pluck('name')->all());
        $this->actingAs($u);
        $this->get('/admin/roles')->assertForbidden();
        $this->get('/admin/usuarios')->assertForbidden();
    }
}
