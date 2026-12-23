<?php

namespace App\Filament\Pages;

use App\Models\Venta;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;

class Comprobante extends Page
{
    protected static string $view = 'ticket';

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    public static function canAccess(): bool
    {
        return auth()->user()?->permite('ventas.ver') ?? false;
    }

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'comprobante/{venta}';

    #[Locked]
    public int $ventaId;

    public function mount(int $venta): void
    {
        $this->ventaId = $venta;
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(), 403);

        return ['venta' => Venta::findOrFail($this->ventaId)];
    }
}
