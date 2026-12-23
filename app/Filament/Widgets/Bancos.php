<?php

namespace App\Filament\Widgets;

use App\Filament\Indicador;
use App\Filament\Resources\CuentaResource;
use App\Models\Cuenta;

class Bancos extends Indicador
{
    protected const PERMISO = 'cuentas.ver';

    protected static ?int $sort = 3;

    protected function datos(): array
    {
        $bancos = Cuenta::where('tipo', 'Banco')->withSum('apuntes as debitos', 'debe')->withSum('apuntes as creditos', 'haber')->orderBy('nombre')->get();
        $total = $this->dinero($bancos->sum(fn ($c) => $c->debitos - $c->creditos));
        $descripcion = $bancos->count().' cuentas bancarias · Sin incluir caja';
        $filas = $bancos->map(fn ($c) => [CuentaResource::getUrl('view', ['record' => $c]), $c->nombre, 'Cuenta '.$c->codigo, $this->dinero($c->debitos - $c->creditos), $c->debitos - $c->creditos < 0 ? 'danger' : 'primary']);

        return compact('total', 'descripcion', 'filas') + ['titulo' => 'Saldos de bancos', 'icono' => 'heroicon-o-building-library', 'enlace' => 'Cuentas', 'vacio' => 'Aún no hay cuentas de tipo Banco.', 'url' => CuentaResource::getUrl('index')];
    }
}
