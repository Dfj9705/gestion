<?php

namespace App\Filament\Resources;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn as C;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PagoManager extends RelationManager
{
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->permite('ventas.ver') ?? false;
    }

    protected static string $relationship = 'pagos';

    protected static ?string $title = 'Pagos';

    public function table(Table $table): Table
    {
        return $table->columns([C::make('created_at')->dateTime()->label('Fecha'), C::make('cuenta.nombre')->label('Cuenta'), C::make('tipo')->getStateUsing(fn ($record) => $record->reversa_de ? 'Reversión' : 'Cobro')->badge(), C::make('importe')->money('GTQ', 100), C::make('referencia')]);
    }
}
