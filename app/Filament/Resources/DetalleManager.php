<?php

namespace App\Filament\Resources;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn as C;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DetalleManager extends RelationManager
{
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->permite('ventas.ver') ?? false;
    }

    protected static string $relationship = 'detalles';

    protected static ?string $title = 'Detalles';

    public function table(Table $table): Table
    {
        return $table->columns([C::make('descripcion'), C::make('cantidad'), C::make('precio')->money('GTQ', 100), C::make('importe')->money('GTQ', 100)]);
    }
}
