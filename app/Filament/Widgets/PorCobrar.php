<?php

namespace App\Filament\Widgets;

use App\Filament\Indicador;
use App\Filament\Resources\VentaResource;
use App\Models\Venta;

class PorCobrar extends Indicador
{
    protected const PERMISO = 'ventas.ver';

    protected static ?int $sort = 2;

    protected function datos(): array
    {
        $q = Venta::whereNotIn('estado', [Venta::ANULADA, Venta::CONFIRMADA])->where('saldo', '>', 0);
        $res = (clone $q)->selectRaw('count(*) as cantidad,sum(saldo) as importe')->first();
        $total = $this->dinero($res->importe ?? 0);
        $descripcion = $res->cantidad.' ventas pendientes · Mayores saldos primero';
        $filas = $q->orderByDesc('saldo')->orderBy('id')->limit(5)->get()->map(fn ($v) => [VentaResource::getUrl('view', ['record' => $v]), $v->receptor['nombre'], '#'.$v->id.' · '.$v->created_at->format('d/m/Y'), $this->dinero($v->saldo), 'warning']);

        return compact('total', 'descripcion', 'filas') + ['titulo' => 'Cuentas por cobrar', 'icono' => 'heroicon-o-clock', 'enlace' => 'Ventas', 'vacio' => 'No hay cobros pendientes.', 'url' => VentaResource::getUrl('index', ['activeTab' => 'cobros'])];
    }
}
