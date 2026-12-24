<?php

namespace App\Filament\Resources;

use Filament\Resources\Pages\ListRecords;

class ListaBancaria extends ListRecords
{
    protected static string $resource = MovimientoBancarioResource::class;

    public function getSubheading(): ?string
    {
        return 'Incluye pagos de ventas y apuntes contables. Consulta los cierres desde Cuentas y bancos → Ver → Conciliaciones.';
    }
}
