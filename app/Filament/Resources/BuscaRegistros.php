<?php

namespace App\Filament\Resources;

use Illuminate\Database\Eloquent\Model;

trait BuscaRegistros
{
    public static function getGlobalSearchResultsLimit(): int
    {
        return 6;
    }

    public static function getGloballySearchableAttributes(): array
    {
        return match (static::class) {
            ClienteResource::class => ['nombre', 'nit'],
            ProductoResource::class => ['nombre', 'sku'],
            CuentaResource::class => ['nombre', 'codigo'],
            VentaResource::class => ['id', 'uuid', 'cliente.nombre'],
            PartidaResource::class => ['concepto', 'id'],
            UsuarioResource::class => ['name', 'email'],
            RolResource::class => ['name'],
            default => ['nombre'],
        };
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        return match (static::class) {
            VentaResource::class => "Venta #{$record->id} · {$record->estado_fel}",
            PartidaResource::class => "Partida #{$record->id} · {$record->concepto}",
            UsuarioResource::class, RolResource::class => $record->name,
            default => $record->nombre,
        };
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return match (static::class) {
            ClienteResource::class => ['NIT' => $record->nit],
            ProductoResource::class => ['SKU' => $record->sku],
            CuentaResource::class => ['Código' => $record->codigo],
            UsuarioResource::class => ['Correo' => $record->email],
            VentaResource::class => ['Cliente' => $record->cliente?->nombre ?? 'CF'],
            default => [],
        };
    }

    public static function getGlobalSearchResultUrl(Model $record): ?string
    {
        if (! static::canView($record)) {
            return null;
        }

        if (static::hasPage('view')) {
            return static::getUrl('view', ['record' => $record]);
        }

        return static::getUrl('index', [
            'tableSearch' => static::class === UsuarioResource::class ? $record->email : static::getGlobalSearchResultTitle($record),
        ]);
    }
}
