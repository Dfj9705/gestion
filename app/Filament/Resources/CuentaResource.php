<?php

namespace App\Filament\Resources;

use App\Bancos;
use App\Filament\FormBanco;
use App\Models\Cuenta;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select as S;
use Filament\Forms\Components\TextInput as T;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn as C;
use Filament\Tables\Table;

class CuentaResource extends \Filament\Resources\Resource
{
    use ConPermisos;

    protected static string $modulo = 'cuentas';

    protected static ?string $model = Cuenta::class;

    protected static ?string $modelLabel = 'cuenta';

    protected static ?string $navigationLabel = 'Cuentas y bancos';

    protected static ?string $pluralModelLabel = 'Cuentas y bancos';

    protected static ?string $navigationGroup = 'Contabilidad';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationIcon = 'heroicon-o-building-library';

    public static function form(Form $form): Form
    {
        return $form->schema([T::make('codigo')->required()->alphaDash()->unique()->maxLength(15), T::make('nombre')->required()->maxLength(120), S::make('tipo')->options(collect(['Banco', 'Activo', 'Pasivo', 'Patrimonio', 'Ingreso', 'Gasto'])->mapWithKeys(fn ($v) => [$v => $v]))->required()->live(),
            T::make('saldo_inicial')->label('Saldo inicial (Q)')->numeric()->step(0.01)->default(0)->live(onBlur: true)
                ->visible(fn (Get $get) => $get('tipo') === 'Banco')->helperText('Usa cero si ya registrarás el saldo mediante una partida manual. Un valor negativo indica sobregiro.'),
            Section::make('Partida de apertura')->columns(2)->schema(FormBanco::campos('apertura'))
                ->visible(fn (Get $get) => $get('tipo') === 'Banco' && (float) $get('saldo_inicial') != 0),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([C::make('codigo')->searchable(), C::make('nombre')->searchable(), C::make('tipo'), C::make('saldo')->label('Debe menos haber')->getStateUsing(fn ($record) => $record->apuntes()->sum('debe') - $record->apuntes()->sum('haber'))->money('GTQ', 100)])->headerActions([CreateAction::make()->visible(fn () => static::canCreate())->createAnother(false)->using(fn (array $data) => Bancos::crearCuenta($data))])->actions([Action::make('transferir')
            ->visible(fn ($record) => auth()->user()->permite('cuentas.transferir') && ($record->tipo === 'Banco' || $record->codigo === '100'))
            ->form(fn ($record) => FormBanco::campos('transferencia', $record->id))
            ->action(fn ($record, array $data) => Bancos::registrar(array_merge($data, ['tipo' => 'transferencia', 'cuenta_id' => $record->id]))),
            Action::make('movimientos')->label('Movimientos')->icon('heroicon-o-arrows-right-left')
                ->visible(fn ($record) => $record->tipo === 'Banco')
                ->url(fn ($record) => MovimientoBancarioResource::getUrl('index', ['tableFilters' => ['cuenta_id' => ['value' => $record->id]]])),
            ViewAction::make()]);
    }

    public static function getRelations(): array
    {
        return [ApunteManager::class, ConciliacionesManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListaCuenta::route('/'), 'view' => VerCuenta::route('/{record}')];
    }
}
