<?php

namespace App;

use App\Models\Cliente;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Set;
use Filament\Notifications\Notification;

class FormCliente
{
    public static function campos(bool $editar = false): array
    {
        return [
            TextInput::make('nit')->label('NIT o CF')->required()->maxLength(20)
                ->mutateStateForValidationUsing(fn ($state) => Nit::normalizar((string) $state))
                ->dehydrateStateUsing(fn ($state) => Nit::normalizar((string) $state))
                ->unique(Cliente::class, 'nit', ignoreRecord: $editar)
                ->suffixAction(Action::make('consultarNit')->label('Consultar NIT')->button()
                    ->icon('heroicon-o-magnifying-glass')
                    ->action(function ($state, Set $set) {
                        try {
                            abort_unless(auth()->user()->permite('clientes.crear') || auth()->user()->permite('clientes.editar'), 403);
                            $nombre = app(Nit::class)->consultar((string) $state);
                            $set('nit', Nit::normalizar($state));
                            $set('nombre', $nombre);
                            Notification::make()->success()->title('NIT activo · Revisa el nombre y completa la dirección')->send();
                        } catch (\RuntimeException $e) {
                            Notification::make()->warning()->title($e->getMessage())->send();
                        }
                    })),
            TextInput::make('nombre')->required()->maxLength(120),
            TextInput::make('direccion')->label('Dirección')->required()->default('Ciudad')->maxLength(150),
        ];
    }
}
