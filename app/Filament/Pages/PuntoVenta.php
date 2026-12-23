<?php

namespace App\Filament\Pages;

use App\FormCliente;
use App\Libro;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Cuenta;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\Tipo;
use App\Models\Venta;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

class PuntoVenta extends Page
{
    protected static string $view = 'filament.pages.pos';

    protected static ?string $slug = 'pos';

    protected static ?string $title = 'Punto de venta';

    protected static ?string $navigationLabel = 'Punto de venta';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationGroup = 'Ventas';

    protected static ?string $navigationIcon = 'heroicon-o-computer-desktop';

    protected ?string $maxContentWidth = 'full';

    #[Locked]
    public array $carrito = [];

    #[Locked]
    public string $operacion;

    #[Locked]
    public ?int $ultima = null;

    public array $cliente = [];

    public string $buscar = '';

    public string $tipo = '';

    public string $categoria = '';

    public string $marca = '';

    public int $pagina = 1;

    public string $abono = '0';

    public ?int $cuenta = null;

    public string $referencia = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->permite('ventas.crear') ?? false;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->iniciar();
    }

    private function iniciar(): void
    {
        $this->operacion = (string) Str::uuid();
        $this->reset('carrito', 'abono', 'referencia', 'cuenta');
        $this->form->fill();
        if ($this->puedeCobrar()) {
            $this->cuenta = Cuenta::where('codigo', '100')->value('id');
        }
        $this->resetValidation();
    }

    public function form(Form $form): Form
    {
        return $form->schema([Select::make('cliente_id')->label('Cliente')->placeholder('Buscar por nombre o NIT')->searchable()->preload()
            ->options(fn () => Cliente::orderBy('nombre')->limit(50)->get()->mapWithKeys(fn ($c) => [$c->id => "$c->nombre · $c->nit"]))
            ->getSearchResultsUsing(fn (string $search) => Cliente::where('nombre', 'like', "%$search%")->orWhere('nit', 'like', "%$search%")->limit(50)->get()->mapWithKeys(fn ($c) => [$c->id => "$c->nombre · $c->nit"])->all())
            ->getOptionLabelUsing(fn ($value) => Cliente::find($value)?->nombre)
            ->required()->exists('clientes', 'id')->createOptionForm(FormCliente::campos())
            ->createOptionAction(fn ($action) => $action->visible(fn () => auth()->user()->permite('clientes.crear')))
            ->createOptionUsing(function ($data) {
                abort_unless(auth()->user()->permite('clientes.crear'), 403);

                return Cliente::create($data)->id;
            })])->statePath('cliente');
    }

    private function puedeCobrar(): bool
    {
        return auth()->user()->permite('ventas.cobrar');
    }

    public function updated(string $name): void
    {
        if (in_array($name, ['tipo', 'categoria', 'marca', 'buscar'])) {
            $this->pagina = 1;
        }
    }

    public function limpiar(): void
    {
        $this->reset('buscar', 'tipo', 'categoria', 'marca', 'pagina');
    }

    public function agregar(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        $p = Producto::findOrFail($id);
        $n = ($this->carrito[$id]['cantidad'] ?? 0) + 1;
        if ($n > min(100000, $p->stock) || $p->precio <= 0) {
            Notification::make()->warning()->title('No hay más unidades disponibles para vender.')->send();

            return;
        }
        $this->carrito[$id] ??= ['producto_id' => $id, 'nombre' => $p->nombre, 'precio' => $p->precio, 'cantidad' => 0];
        $this->carrito[$id]['cantidad'] = $n;
    }

    public function cantidad(int $id, string $cantidad): void
    {
        abort_unless(static::canAccess(), 403);
        if (! isset($this->carrito[$id])) {
            return;
        }
        $n = filter_var($cantidad, FILTER_VALIDATE_INT);
        $p = Producto::findOrFail($id);
        if (! $n || $n < 1 || $n > min(100000, $p->stock)) {
            Notification::make()->warning()->title("Cantidad inválida. Existencias: $p->stock.")->send();

            return;
        }
        $this->carrito[$id]['cantidad'] = $n;
    }

    public function restar(int $id): void
    {
        if (isset($this->carrito[$id]) && --$this->carrito[$id]['cantidad'] < 1) {
            unset($this->carrito[$id]);
        }
    }

    public function quitar(int $id): void
    {
        unset($this->carrito[$id]);
    }

    public function vaciar(): void
    {
        $this->reset('carrito', 'abono', 'referencia');
        $this->resetValidation();
    }

    private function total(): int
    {
        return array_sum(array_map(fn ($i) => $i['cantidad'] * $i['precio'], $this->carrito));
    }

    public function completar(): void
    {
        abort_unless($this->puedeCobrar(), 403);
        $this->abono = number_format($this->total() / 100, 2, '.', '');
    }

    public function vender(): void
    {
        abort_unless(static::canAccess(), 403);
        if (! $this->carrito) {
            return;
        }
        $d = $this->form->getState();
        if ($this->puedeCobrar()) {
            $this->validate(['abono' => ['required', 'numeric', 'min:0', 'regex:/^\d{1,9}(\.\d{1,2})?$/'], 'referencia' => 'max:120', 'cuenta' => 'nullable|integer']);
            if (Libro::q($this->abono) > $this->total()) {
                $this->addError('abono', 'El abono supera el total de la venta.');

                return;
            }
            if ((float) $this->abono > 0 && ! Cuenta::whereKey($this->cuenta)->where(fn ($q) => $q->where('codigo', '100')->orWhere('tipo', 'Banco'))->exists()) {
                $this->addError('cuenta', 'Selecciona caja o banco.');

                return;
            }
            $d += ['abono' => $this->abono, 'cuenta_id' => $this->cuenta, 'referencia' => $this->referencia];
        }
        $d += ['items' => array_values($this->carrito), 'operacion_pos' => $this->operacion];
        try {
            $venta = Venta::where('operacion_pos', $this->operacion)->first() ?? Libro::vender($d);
        } catch (UniqueConstraintViolationException $e) {
            $venta = Venta::where('operacion_pos', $this->operacion)->first() ?? throw $e;
        }
        $this->ultima = $venta->id;
        $this->iniciar();
        Notification::make()->success()->title("Venta #$venta->id registrada")->send();
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(), 403);
        $q = Producto::query()->select(['id', 'nombre', 'sku', 'imagen', 'imagen_alt', 'precio', 'stock']);
        foreach (['tipo', 'categoria', 'marca'] as $k) {
            if ($this->$k !== '') {
                $q->where($k.'_id', (int) $this->$k);
            }
        }
        $term = trim($this->buscar);
        if ($term !== '') {
            $q->where(fn ($s) => $s->where('nombre', 'like', "%$term%")->orWhere('sku', 'like', "%$term%"));
        }
        $productos = $q->orderByRaw('CASE WHEN stock > 0 THEN 0 ELSE 1 END')->orderBy('nombre')->orderBy('id')->paginate(12, ['*'], 'pagina', max(1, $this->pagina));
        $filtros = ['tipo' => Tipo::orderBy('nombre')->pluck('nombre', 'id'), 'categoria' => Categoria::orderBy('nombre')->pluck('nombre', 'id'), 'marca' => Marca::orderBy('nombre')->pluck('nombre', 'id')];
        $total = $this->total();
        $cobrar = $this->puedeCobrar();
        $cuentas = $cobrar ? Cuenta::where('codigo', '100')->orWhere('tipo', 'Banco')->pluck('nombre', 'id') : [];

        return compact('productos', 'filtros', 'total', 'cuentas', 'cobrar');
    }
}
