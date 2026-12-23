<?php

namespace App\Filament\Widgets;

use Filament\Widgets\AccountWidget;

class Bienvenida extends AccountWidget
{
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return ! VentasHoy::canView() && ! Bancos::canView() && ! Existencias::canView();
    }
}
