<?php

namespace App\Filament\Resources;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class VerProducto extends ViewRecord
{
    protected static string $resource = ProductoResource::class;

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([ImageEntry::make('imagen')->disk('fotos')->visibility('private')->label('Foto'), TextEntry::make('sku'), TextEntry::make('nombre'), TextEntry::make('tipo.nombre')->label('Tipo')->placeholder('Sin asignar'), TextEntry::make('categoria.nombre')->label('Categoría')->placeholder('Sin asignar'), TextEntry::make('marca.nombre')->label('Marca')->placeholder('Sin asignar'), TextEntry::make('stock'), TextEntry::make('stock_minimo')->label('Mínimo'), TextEntry::make('precio')->money('GTQ', 100), TextEntry::make('valor')->money('GTQ', 100),
            Section::make('Tienda en línea')->columns(2)->schema([
                TextEntry::make('slug')->placeholder('Sin asignar'), TextEntry::make('precio_web')->label('Precio en línea')->money('GTQ', 100)->placeholder('Precio habitual'),
                IconEntry::make('visible_web')->label('Disponible para la tienda')->boolean(),
                IconEntry::make('destacado')->boolean(),
                TextEntry::make('peso_gramos')->label('Peso de envío (g)'), TextEntry::make('imagen_alt')->label('Texto alternativo'),
                TextEntry::make('resumen'), TextEntry::make('descripcion_web')->label('Descripción completa')])]);
    }
}
