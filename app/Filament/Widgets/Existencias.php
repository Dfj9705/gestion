<?php

namespace App\Filament\Widgets;

use App\Filament\Indicador;
use App\Filament\Resources\ProductoResource;
use App\Models\Producto;

class Existencias extends Indicador
{
    protected const PERMISO = 'productos.ver';

    protected static ?int $sort = 4;

    protected function datos(): array
    {
        $q = Producto::whereColumn('stock', '<=', 'stock_minimo');
        $res = (clone $q)->selectRaw('count(*) as cantidad, sum(case when stock=0 then 1 else 0 end) as agotados')->first();
        $total = $res->cantidad.($res->cantidad === 1 ? ' producto' : ' productos');
        $descripcion = ($res->agotados ?? 0).' agotados · Stock igual o inferior al mínimo';
        $filas = $q->orderBy('stock')->orderBy('nombre')->limit(5)->get()->map(fn ($p) => [ProductoResource::getUrl('view', ['record' => $p]), $p->nombre, $p->sku.' · Mínimo '.$p->stock_minimo, $p->stock === 0 ? 'Agotado' : $p->stock.' uds.', $p->stock === 0 ? 'danger' : 'warning']);

        return compact('total', 'descripcion', 'filas') + ['titulo' => 'Inventario bajo', 'icono' => 'heroicon-o-cube', 'enlace' => 'Ver todos', 'vacio' => 'Todos los productos superan su mínimo.', 'url' => ProductoResource::getUrl('index', ['tableFilters' => ['bajo' => ['isActive' => true]]])];
    }
}
