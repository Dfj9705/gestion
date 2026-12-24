<?php

namespace App\Filament\Resources;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\TextColumn as C;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ConciliacionesManager extends RelationManager
{
    protected static string $relationship = 'conciliaciones';

    protected static ?string $title = 'Conciliaciones';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->tipo === 'Banco' && CuentaResource::canAccess();
    }

    public function table(Table $table): Table
    {
        return $table->defaultSort('corte', 'desc')->columns([
            C::make('corte'), C::make('referencia')->searchable(),
            C::make('anterior')->money('GTQ', 100), C::make('extracto')->money('GTQ', 100),
            C::make('libros')->money('GTQ', 100), C::make('pendiente')->label('Libros menos extracto')->getStateUsing(fn ($record) => $record->libros - $record->extracto)->money('GTQ', 100),
            C::make('usuario.name')->label('Responsable'),
        ])->actions([
            Action::make('detalle')->label('Ver movimientos')->modalHeading('Movimientos del corte')
                ->modalContent(fn ($record) => view('corte-bancario', ['lineas' => $record->apuntes()->with('partida')->get()]))
                ->modalSubmitAction(false)->modalCancelActionLabel('Cerrar'),
        ]);
    }
}
