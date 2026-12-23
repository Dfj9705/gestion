<?php

namespace App\Filament\Widgets;

use App\Filament\Indicador;
use App\Filament\Resources\VentaResource;
use App\Models\Venta;

class VentasHoy extends Indicador
{
    protected const PERMISO = 'ventas.ver';

    protected static ?int $sort = 1;

    protected function datos(): array
    {
        $hoy = today();
        $q = Venta::whereNotIn('estado', [Venta::ANULADA, Venta::CONFIRMADA])->where('created_at', '>=', $hoy)->where('created_at', '<', $hoy->copy()->addDay());
        $res = (clone $q)->selectRaw('count(*) as cantidad, sum(total) as importe')->first();
        $total = $this->dinero($res->importe ?? 0);
        $descripcion = $hoy->format('d/m/Y').' · '.$res->cantidad.' ventas · IVA incluido';
        $filas = $q->latest()->orderByDesc('id')->limit(5)->get()->map(fn ($v) => [VentaResource::getUrl('view', ['record' => $v]), $v->receptor['nombre'], '#'.$v->id.' · '.$v->created_at->format('H:i'), $this->dinero($v->total), 'success']);

        return compact('total', 'descripcion', 'filas') + ['titulo' => 'Ventas del día', 'icono' => 'heroicon-o-shopping-cart', 'enlace' => 'Ventas', 'vacio' => 'Sin ventas registradas hoy.', 'url' => VentaResource::getUrl('index')];
    }
}
