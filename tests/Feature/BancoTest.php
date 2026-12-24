<?php

namespace Tests\Feature;

use App\Bancos;
use App\Filament\Resources\ConciliacionesManager;
use App\Filament\Resources\ListaBancaria;
use App\Filament\Resources\ListaCuenta;
use App\Filament\Resources\VerCuenta;
use App\Libro;
use App\Models\Conciliacion;
use App\Models\Cuenta;
use App\Models\Partida;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class BancoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): void
    {
        $this->actingAs(User::factory()->create()->assignRole(1));
    }

    private function datos(string $codigo = '101'): array
    {
        return ['codigo' => $codigo, 'nombre' => 'Banco '.$codigo, 'tipo' => 'Banco', 'saldo_inicial' => '1000.50', 'fecha' => today()->toDateString(), 'referencia' => 'Aporte', 'contra_id' => Cuenta::whereCodigo('300')->firstOrFail()->id];
    }

    private function mov(Cuenta $b, string $tipo, string $contra = '520'): array
    {
        return ['tipo' => $tipo, 'cuenta_id' => $b->id, 'importe' => '10.25', 'fecha' => today()->toDateString(), 'referencia' => 'Soporte', 'contra_id' => Cuenta::whereCodigo($contra)->firstOrFail()->id];
    }

    private function saldo(Cuenta $b): int
    {
        return $b->apuntes()->sum('debe') - $b->apuntes()->sum('haber');
    }

    private function rechaza(callable $accion): void
    {
        $n = Partida::count();
        try {
            $accion();
            $this->fail('Se esperaba rechazo');
        } catch (ValidationException $e) {
            $this->assertSame($n, Partida::count());
        }
    }

    public function test_apertura_y_formularios(): void
    {
        $this->admin();
        Livewire::test(ListaCuenta::class)->callTableAction('create', data: $this->datos())->assertHasNoTableActionErrors();
        $b = Cuenta::whereCodigo('101')->firstOrFail();
        $this->assertSame(100050, $this->saldo($b));
        $this->get('/admin/movimientos-bancarios')->assertOk()->assertSee('Apertura bancaria');
        $this->get('/admin/cuentas/'.$b->id)->assertOk();
        Livewire::test(ListaBancaria::class)->callTableAction('registrar', data: $this->mov($b, 'comision'))->assertHasNoTableActionErrors();
        $this->assertSame(99025, $this->saldo($b));
        Livewire::test(ListaCuenta::class)->callTableAction('transferir', $b, data: $this->mov($b, 'transferencia', '100'))->assertHasNoTableActionErrors();
        $this->assertSame(98000, $this->saldo($b));
        Livewire::test(ListaBancaria::class)->callTableAction('conciliar', data: [
            'cuenta_id' => $b->id, 'corte' => today()->toDateString(), 'extracto' => '980', 'referencia' => 'Banco', 'lineas' => $b->apuntes()->pluck('id')->all(),
        ])->assertHasNoTableActionErrors();
        $this->assertSame(1, Conciliacion::count());
        Livewire::test(ConciliacionesManager::class, ['ownerRecord' => $b, 'pageClass' => VerCuenta::class])->assertCanSeeTableRecords(Conciliacion::all());
    }

    public function test_operaciones_y_cheques(): void
    {
        $this->admin();
        $b = Bancos::crearCuenta($this->datos());
        $d = Bancos::crearCuenta(['saldo_inicial' => 0] + $this->datos('102'));
        $this->assertSame(1, Partida::count());
        foreach (['ingreso', 'egreso', 'deposito', 'retiro', 'gasto', 'comision'] as $tipo) {
            Bancos::registrar($this->mov($b, $tipo, $tipo === 'ingreso' ? '400' : '520'));
        }
        $this->assertSame(98000, $this->saldo($b));
        Bancos::registrar($this->mov($b, 'transferencia', '102'));
        $this->assertSame(1025, $this->saldo($d));
        $this->assertSame(96975, $this->saldo($b));
        $ch = $this->mov($b, 'cheque') + ['beneficiario' => 'Prueba', 'cheque' => 'ABC-001'];
        Bancos::registrar($ch);
        $this->rechaza(fn () => Bancos::registrar($ch));
        $this->rechaza(fn () => Bancos::registrar($this->mov($b, 'transferencia', '101')));
        $this->rechaza(fn () => Bancos::registrar($this->mov($b, 'comision', '300')));
        $this->rechaza(fn () => Bancos::crearCuenta(['contra_id' => $b->id] + $this->datos('103')));
        $this->assertFalse(Cuenta::whereCodigo('103')->exists());
        foreach (Partida::all() as $p) {
            $this->assertSame(2, $p->apuntes()->count());
            $this->assertEquals($p->apuntes()->sum('debe'), $p->apuntes()->sum('haber'));
        }
    }

    public function test_conciliacion_arrastra_pendientes_y_rechaza_diferencias(): void
    {
        $this->admin();
        $ayer = today()->subDay()->toDateString();
        $b = Bancos::crearCuenta(['fecha' => $ayer] + $this->datos());
        $d = Bancos::crearCuenta(['fecha' => $ayer] + $this->datos('102'));
        $id = $b->apuntes()->first()->id;
        Libro::asiento('Cobro existente', [['101', 500], ['110', -500]], $ayer);
        $cut = ['corte' => $ayer, 'cuenta_id' => $b->id, 'referencia' => 'Primero', 'lineas' => [$id], 'extracto' => '1000.50'];
        $this->rechaza(fn () => Bancos::conciliar(['extracto' => 0] + $cut));
        $this->rechaza(fn () => Bancos::conciliar(['lineas' => [$d->apuntes()->first()->id]] + $cut));
        $c = Bancos::conciliar($cut);
        $this->assertEquals(100550, $c->libros);
        $this->rechaza(fn () => Bancos::conciliar($cut));
        $q = Bancos::pendientes($b->id, today()->toDateString());
        $this->assertSame(1, $q->count());
        Bancos::conciliar(['lineas' => $q->pluck('id')->all(), 'extracto' => '1005.50', 'corte' => today()->toDateString()] + $cut);
        $this->assertSame(0, $q->count());
        $this->assertSame(3, Partida::count());
    }

    public function test_archivo_privado_y_permisos(): void
    {
        $this->admin();
        Storage::fake('local');
        $b = Bancos::crearCuenta($this->datos());
        $op = Bancos::registrar($this->mov($b, 'gasto') + ['archivo' => UploadedFile::fake()->image('recibo.png')]);
        Storage::disk('local')->assertExists($op->archivo);
        $url = route('bancos.soporte', $op->partida_id);
        $this->get($url)->assertOk();
        $r = Role::guardarRol(['name' => 'Consulta bancos', 'permisos' => ['cuentas.ver']]);
        $u = User::factory()->create()->assignRole($r->id);
        $this->actingAs($u);
        Livewire::test(ListaBancaria::class)->assertTableActionHidden('registrar')->assertTableActionHidden('conciliar');
        $r->syncPermissions(['clientes.ver']);
        $u->refresh();
        $this->get($url)->assertForbidden();
        $this->get('/admin/movimientos-bancarios')->assertForbidden();
    }
}
