<?php

namespace App\Filament\Resources;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class VerCliente extends ViewRecord
{
    protected static string $resource = ClienteResource::class;

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([TextEntry::make('nombre'), TextEntry::make('nit'), TextEntry::make('direccion')]);
    }
}
