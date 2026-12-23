<?php

namespace App\Filament;

use Filament\Widgets\Widget;

abstract class Indicador extends Widget
{
    protected static string $view = 'filament.widgets.indicador';

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()?->permite(static::PERMISO) ?? false;
    }

    final protected function getViewData(): array
    {
        abort_unless(static::canView(), 403);

        return $this->datos();
    }

    abstract protected function datos(): array;

    protected function dinero($centavos): string
    {
        return 'Q '.number_format($centavos / 100, 2, '.', ',');
    }
}
