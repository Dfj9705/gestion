<?php

namespace App\Filament\Resources;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class VerCuenta extends ViewRecord
{
    protected static string $resource = CuentaResource::class;

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([TextEntry::make('codigo'), TextEntry::make('nombre'), TextEntry::make('tipo')]);
    }
}
