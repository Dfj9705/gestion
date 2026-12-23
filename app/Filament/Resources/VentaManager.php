<?php

namespace App\Filament\Resources;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn as C;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class VentaManager extends RelationManager
{
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->permite('ventas.ver') ?? false;
    }

    protected static string $relationship = 'ventas';

    protected static ?string $title = 'Ventas';

    public function table(Table $table): Table
    {
        return $table->columns([C::make('id'), C::make('created_at')->dateTime()->label('Fecha'), C::make('cliente.nombre')->label('Cliente')->searchable(), C::make('total')->money('GTQ', 100), C::make('saldo')->money('GTQ', 100), C::make('estado')->formatStateUsing(fn ($record) => $record->estado_fel), C::make('uuid')->searchable()]);
    }
}
