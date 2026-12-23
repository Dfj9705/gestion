<?php

namespace App\Filament\Resources;

use App\Filament\Pages\PuntoVenta;
use App\Models\Venta;
use Filament\Actions\Action;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListaVenta extends ListRecords
{
    protected static string $resource = VentaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pos')
                ->label('Abrir POS')
                ->icon('heroicon-o-computer-desktop')
                ->visible(fn () => PuntoVenta::canAccess())
                ->url(fn () => PuntoVenta::getUrl()),
        ];
    }

    public function getTabs(): array
    {
        return [
            'todas' => Tab::make('Todas')->icon('heroicon-o-rectangle-stack'),
            'cobros' => Tab::make('Por cobrar')->icon('heroicon-o-clock')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->whereNotIn('estado', [Venta::ANULADA, Venta::CONFIRMADA])->where('saldo', '>', 0)),
            'anuladas' => Tab::make('Anuladas')->icon('heroicon-o-no-symbol')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->whereIn('estado', [Venta::ANULADA, Venta::CONFIRMADA])),
        ];
    }
}
