<?php

namespace App\Filament\Pages;

use App\CertificarVenta;
use App\Models\Venta;
use Filament\Actions\Action;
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

    private function venta(): Venta
    {
        abort_unless(static::canAccess(), 403);

        return Venta::findOrFail($this->ventaId);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('emitir')
                ->label('Emitir factura FEL')
                ->icon('heroicon-o-document-check')
                ->visible(fn () => CertificarVenta::disponible($this->venta()))
                ->requiresConfirmation()
                ->modalHeading(fn () => 'Certificar venta #'.$this->ventaId)
                ->modalDescription(fn () => CertificarVenta::confirmacion($this->venta()))
                ->modalSubmitActionLabel('Confirmar y enviar a Tekra')
                ->action(fn () => app(CertificarVenta::class)->certificar($this->venta())),
            Action::make('termica')
                ->label('Factura térmica · 80 mm')
                ->icon('heroicon-o-printer')
                ->visible(function () {
                    $venta = $this->venta();

                    return filled($venta->uuid) && filled($venta->xml);
                })
                ->url(fn () => url("factura/{$this->ventaId}/termica"))
                ->openUrlInNewTab(),
        ];
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(), 403);

        return ['venta' => $this->venta()];
    }
}
