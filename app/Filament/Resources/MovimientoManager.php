<?php

namespace App\Filament\Resources;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn as C;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class MovimientoManager extends RelationManager
{
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->permite('productos.ver') ?? false;
    }

    protected static string $relationship = 'movimientos';

    protected static ?string $title = 'Movimientos';

    public function table(Table $table): Table
    {
        return $table->columns([C::make('created_at')->dateTime()->label('Fecha'), C::make('motivo'), C::make('unidades'), C::make('importe')->money('GTQ', 100)]);
    }
}
