<?php

namespace App\Filament\Resources;

use App\Filament\Catalogo;
use App\Models\Tipo;

class TipoResource extends Catalogo
{
    protected static ?string $model = Tipo::class;

    protected static ?string $modelLabel = 'tipo';

    protected static ?string $navigationLabel = 'Tipos de producto';

    protected static ?string $pluralModelLabel = 'Tipos de producto';

    protected static ?string $slug = 'tipos';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    public static function getPages(): array
    {
        return ['index' => ListaTipo::route('/')];
    }
}
