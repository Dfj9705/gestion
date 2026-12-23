<?php

namespace App\Filament\Resources;

use App\Models\Cuenta;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn as C;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ApunteManager extends RelationManager
{
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->permite($ownerRecord instanceof Cuenta ? 'cuentas.ver' : 'partidas.ver') ?? false;
    }

    protected static string $relationship = 'apuntes';

    protected static ?string $title = 'Apuntes';

    public function table(Table $table): Table
    {
        return $table->columns([C::make('partida.fecha')->label('fecha'), C::make('partida.concepto')->label('concepto'), C::make('cuenta.nombre')->label('Cuenta'), C::make('debe')->money('GTQ', 100), C::make('haber')->money('GTQ', 100)]);
    }
}
