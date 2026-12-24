<?php

namespace App\Filament\Resources;

use App\Bancos;
use App\Filament\FormBanco;
use App\Models\Apunte;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn as C;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MovimientoBancarioResource extends Resource
{
    protected static ?string $model = Apunte::class;

    protected static ?string $slug = 'movimientos-bancarios';

    protected static ?string $navigationGroup = 'Contabilidad';

    protected static ?string $navigationLabel = 'Movimientos bancarios';

    protected static ?string $pluralModelLabel = 'Movimientos bancarios';

    protected static ?string $modelLabel = 'movimiento bancario';

    protected static ?string $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return auth()->user()?->permite('cuentas.ver') ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereHas('cuenta', fn ($q) => $q->where('tipo', 'Banco'))
            ->with(['cuenta', 'partida.operacionBancaria', 'conciliacion']);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([
            C::make('partida.fecha')->label('Fecha')->sortable(),
            C::make('cuenta.nombre')->label('Banco')->searchable(),
            C::make('partida.concepto')->label('Concepto')->searchable()->wrap()->description(fn ($record) => $record->partida->operacionBancaria?->beneficiario),
            C::make('partida.operacionBancaria.beneficiario')->searchable()->toggleable(isToggledHiddenByDefault: true),
            C::make('debe')->label('Entrada')->money('GTQ', 100)->color('success'),
            C::make('haber')->label('Salida')->money('GTQ', 100)->color('danger'),
            C::make('conciliacion.corte')->label('Conciliación')->badge()->default('Pendiente')
                ->color(fn ($record) => $record->conciliacion_id ? 'success' : 'warning'),
            C::make('partida_id')->label('Partida')->url(fn ($record) => PartidaResource::canAccess() ? PartidaResource::getUrl('view', ['record' => $record->partida_id]) : null),
        ])->filters([
            SelectFilter::make('cuenta_id')->label('Banco')->options(fn () => FormBanco::cuentas()),
            SelectFilter::make('tipo')->options(['apertura' => 'Saldo inicial'] + Bancos::TIPOS + ['asiento' => 'Otros apuntes'])
                ->query(function (Builder $query, array $data) {
                    $tipo = $data['value'] ?? null;
                    if (! $tipo) {
                        return $query;
                    }
                    if ($tipo === 'asiento') {
                        return $query->whereDoesntHave('partida.operacionBancaria', fn ($q) => $q->where('tipo', '!=', 'asiento'));
                    }

                    return $query->whereHas('partida.operacionBancaria', fn ($q) => $q->where('tipo', $tipo));
                }),
            SelectFilter::make('estado')->label('Conciliación')->options(['pendiente' => 'Pendientes', 'cerrado' => 'Conciliados'])
                ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                    'pendiente' => $query->whereNull('conciliacion_id'),'cerrado' => $query->whereNotNull('conciliacion_id'),default => $query
                }),
            Filter::make('periodo')->form([DatePicker::make('desde'), DatePicker::make('hasta')])
                ->query(fn (Builder $query, array $data) => $query->whereHas('partida', fn ($q) => $q
                    ->when($data['desde'] ?? null, fn ($q, $d) => $q->where('fecha', '>=', $d))
                    ->when($data['hasta'] ?? null, fn ($q, $d) => $q->where('fecha', '<=', $d)))),
        ])->headerActions([
            Action::make('registrar')->label('Nuevo movimiento')->icon('heroicon-o-plus')
                ->visible(fn () => count(FormBanco::tipos()) > 0)->form(fn () => FormBanco::campos())
                ->modalHeading('Registrar movimiento bancario')->modalSubmitActionLabel('Registrar y crear partida')
                ->modalDescription('Usa Depósito o Retiro para mover efectivo entre caja y banco. No repitas los pagos del POS. Los cheques se descuentan al emitirlos.')
                ->action(function (array $data) {
                    $op = Bancos::registrar($data);
                    Notification::make()->success()->title('Movimiento registrado · Partida #'.$op->partida_id)->send();
                }),
            Action::make('conciliar')->label('Conciliar extracto')->color('gray')->icon('heroicon-o-check-circle')
                ->visible(fn () => auth()->user()->permite('cuentas.conciliar'))->form(fn () => FormBanco::conciliar())
                ->modalHeading('Conciliación bancaria')->modalSubmitActionLabel('Cerrar conciliación')
                ->modalDescription('El saldo anterior más los movimientos marcados debe coincidir con el extracto. Los no marcados pasarán al siguiente corte. El cierre es definitivo.')
                ->action(function (array $data) {
                    Bancos::conciliar($data);
                    Notification::make()->success()->title('Extracto conciliado')->send();
                }),
        ])->actions([
            Action::make('adjuntar')->label('Adjuntar')->icon('heroicon-o-paper-clip')
                ->visible(fn ($record) => auth()->user()->permite('cuentas.movimientos') && ! $record->partida->operacionBancaria?->archivo)
                ->form([FormBanco::archivo()->required()])
                ->action(fn ($record, array $data) => Bancos::adjuntar($record, $data['archivo'])),
            Action::make('soporte')->label('Comprobante')->icon('heroicon-o-arrow-down-tray')
                ->visible(fn ($record) => filled($record->partida->operacionBancaria?->archivo))
                ->url(fn ($record) => route('bancos.soporte', $record->partida_id)),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListaBancaria::route('/')];
    }
}
