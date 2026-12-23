<?php

namespace App\Filament\Resources;

use App\Filament\Catalogo;
use App\Models\Marca;

class MarcaResource extends Catalogo
{
    protected static ?string $model = Marca::class;

    protected static ?string $modelLabel = 'marca';

    protected static ?string $pluralModelLabel = 'Marcas';

    protected static ?string $slug = 'marcas';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    public static function getPages(): array
    {
        return ['index' => ListaMarca::route('/')];
    }
}
