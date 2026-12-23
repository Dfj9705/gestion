<?php

namespace App\Filament\Pages;

use App\Reporte;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Page;

class Reportes extends Page
{
    protected static string $view = 'reporte';

    protected static ?string $navigationGroup = 'Contabilidad';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Reportes';

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    public static function getNavigationItems(): array
    {
        $items = parent::getNavigationItems();
        foreach (Reporte::TIPOS as $orden => $tipo) {
            $items[] = NavigationItem::make($tipo)
                ->group(static::getNavigationGroup())
                ->parentItem(static::getNavigationLabel())
                ->sort(10 + $orden)
                ->url(static::getUrl(['tipo' => $tipo] + (request()->routeIs(static::getRouteName())
                    ? request()->only(['desde', 'hasta'])
                    : [])))
                ->isActiveWhen(fn () => request()->routeIs(static::getRouteName())
                    && request('tipo', 'Balance general') === $tipo);
        }

        return $items;
    }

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
