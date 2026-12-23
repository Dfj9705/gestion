<?php

namespace App\Filament\Resources;

use App\Libro;
use App\Models\Cuenta;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Select as S;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TextInput as T;
use Filament\Forms\Form;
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
        return $form->schema([T::make('codigo')->required()->alphaDash()->unique()->maxLength(15), T::make('nombre')->required()->maxLength(120), S::make('tipo')->options(collect(['Banco', 'Activo', 'Pasivo', 'Patrimonio', 'Ingreso', 'Gasto'])->mapWithKeys(fn ($v) => [$v => $v]))->required()]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([C::make('codigo')->searchable(), C::make('nombre')->searchable(), C::make('tipo'), C::make('saldo')->label('Debe menos haber')->getStateUsing(fn ($record) => $record->apuntes()->sum('debe') - $record->apuntes()->sum('haber'))->money('GTQ', 100)])->headerActions([CreateAction::make()->visible(fn () => static::canCreate())->createAnother(false)])->actions([Action::make('transferir')
            ->visible(fn ($record) => auth()->user()->permite('cuentas.transferir') && ($record->tipo === 'Banco' || $record->codigo === '100'))
            ->form([
                Select::make('destino')->options(fn ($record) => Cuenta::whereKeyNot($record->id)->where(fn ($q) => $q->where('tipo', 'Banco')->orWhere('codigo', '100'))->pluck('nombre', 'codigo'))->required(),
                TextInput::make('importe')->numeric()->step(.01)->minValue(.01)->required(),
                TextInput::make('referencia')->required()->maxLength(120),
            ])->action(function ($record, $data) {
                $m = Libro::q($data['importe']);
                Libro::asiento('Transferencia · '.$data['referencia'], [[$record->codigo, -$m], [$data['destino'], $m]]);
            }), ViewAction::make()]);
    }

    public static function getRelations(): array
    {
        return [ApunteManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListaCuenta::route('/'), 'view' => VerCuenta::route('/{record}')];
    }
}
