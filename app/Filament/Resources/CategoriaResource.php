<?php

namespace App\Filament\Resources;

use App\Filament\Catalogo;
use App\Models\Categoria;

class CategoriaResource extends Catalogo
{
    protected static ?string $model = Categoria::class;

    protected static ?string $modelLabel = 'categoría';

    protected static ?string $pluralModelLabel = 'Categorías';

    protected static ?string $slug = 'categorias';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationIcon = 'heroicon-o-folder';

    public static function getPages(): array
    {
        return ['index' => ListaCategoria::route('/')];
    }
}
