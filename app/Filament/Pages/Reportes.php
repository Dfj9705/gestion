<?php

namespace App\Filament\Pages;

use App\Reporte;
use Filament\Pages\Page;

class Reportes extends Page
{
    protected static string $view = 'reporte';

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    public static function canAccess(): bool
    {
        return auth()->user()?->permite('reportes.ver') ?? false;
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(), 403);

        return (new Reporte)();
    }
}
