<?php

namespace App\Filament\Resources;

use Illuminate\Database\Eloquent\Model;

trait ConPermisos
{
    use BuscaRegistros;

    public static function can(string $action, ?Model $record = null): bool
    {
        $permiso = match ($action) {
            'view','viewAny' => 'ver','create' => 'crear','update' => 'editar',default => null
        };

        return $permiso && auth()->user()?->permite(static::$modulo.'.'.$permiso);
    }
}
