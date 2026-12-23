<?php

namespace App\Filament\Resources;

use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class VerPartida extends ViewRecord
{
    protected static string $resource = PartidaResource::class;

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([TextEntry::make('id'), TextEntry::make('fecha'), TextEntry::make('concepto'), TextEntry::make('usuario')]);
    }
}
