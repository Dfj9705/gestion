<x-filament-widgets::widget>
    <x-filament::section>
        <div wire:poll.60s.visible class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <x-filament::icon :icon="$icono" class="h-5 w-5 text-primary-600 dark:text-primary-400" />
                    <h2 class="text-base font-semibold text-gray-950 dark:text-white">{{ $titulo }}</h2>
                </div>
                <x-filament::link :href="$url" icon="heroicon-m-arrow-up-right" icon-position="after">{{ $enlace }}</x-filament::link>
            </div>
            <div>
                <div class="text-3xl font-bold tracking-tight text-gray-950 dark:text-white" style="font-variant-numeric:tabular-nums">{{ $total }}</div>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $descripcion }}</p>
            </div>
            <div class="divide-y divide-gray-200 dark:divide-white/10" style="max-height:17rem;overflow:auto">
                @forelse ($filas as [$destino,$nombre,$detalle,$valor,$color])
                    <a href="{{ $destino }}" class="flex items-center justify-between gap-3 py-3 hover:bg-gray-50 dark:hover:bg-white/5">
                        <div class="min-w-0">
                            <div class="truncate text-sm font-medium text-gray-950 dark:text-white" title="{{ $nombre }}">{{ $nombre }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $detalle }}</div>
                        </div>
                        <x-filament::badge :color="$color">{{ $valor }}</x-filament::badge>
                    </a>
                @empty
                    <div class="py-3 text-sm text-gray-500 dark:text-gray-400">{{ $vacio }}</div>
                @endforelse
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
