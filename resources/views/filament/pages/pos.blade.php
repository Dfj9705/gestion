<x-filament-panels::page>
<style>
.pos{--stroke:#e4e7eb;--paper:white;--ink:#111827;--muted:#64748b;--accent:#0f766e;--wash:#f0fdfa;display:grid;grid-template-columns:minmax(0,1fr) minmax(310px,32%);gap:22px;align-items:start;color:var(--ink);font-size:14px}
.dark .pos{--stroke:#393940;--paper:#18181b;--ink:#fafafa;--muted:#a1a1aa;--accent:#5eead4;--wash:#123432}
.pos-row,.pos-price{display:flex;align-items:center;justify-content:space-between;gap:8px}
.pos small,.pos .hint{color:var(--muted);font-size:12px}
.pos-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(160px,100%),1fr));gap:14px}
.pos .card,.pos-aside{background:var(--paper);border:1px solid var(--stroke);border-radius:14px;overflow:hidden;box-shadow:0 1px 2px #00000008}
.pos .card{display:flex;flex-direction:column;text-align:left;transition:border-color .15s}
.pos .card:is(:hover,:focus-visible):enabled{border-color:var(--accent);box-shadow:0 0 0 1px var(--accent)}
.pos .card:disabled{cursor:default;opacity:.65}
.pos-img{position:relative;width:100%;aspect-ratio:1.45;background:linear-gradient(140deg,#94a3b814,#94a3b82b);display:grid;place-items:center}
.pos-img img{position:absolute;width:100%;height:100%;object-fit:contain}
.pos-img span{position:absolute;top:8px;right:8px;padding:3px 9px;background:var(--paper);border:1px solid var(--stroke);border-radius:20px;font-size:11px;font-weight:600}
.pos-info{padding:12px;display:flex;flex-direction:column;gap:5px;flex:1;width:100%;overflow-wrap:anywhere}
.pos-price{margin-top:auto;padding-top:8px;color:var(--accent);font-weight:700;font-size:16px}
.pos-filters{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
.pos-aside{position:sticky;top:80px;max-height:calc(100vh - 100px);overflow-y:auto;padding:18px}
.pos .line{border-bottom:1px solid var(--stroke);padding:12px 0}
.pos-step{display:flex;align-items:center;gap:3px;font-weight:600;font-variant-numeric:tabular-nums}
.pos-step button{width:30px;height:30px;border-radius:8px;border:1px solid var(--stroke);font-size:18px}
.pos-step button:hover{color:var(--accent);background:var(--wash)}
.pos-link{color:var(--accent);font-weight:600;font-size:13px}
.pos-total{background:var(--wash);padding:12px;border-radius:10px;font-variant-numeric:tabular-nums}
.pos .empty{color:var(--muted);text-align:center;padding:24px 8px;font-size:13px}
.pos .err{color:#dc2626;font-size:13px}
@media(max-width:1150px){.pos{grid-template-columns:minmax(0,1fr) 300px;gap:12px}.pos-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}}
@media(max-width:760px){.pos{display:flex;flex-direction:column}.pos>div,.pos-aside{width:100%}.pos-aside{position:static;max-height:none}.pos-filters{grid-template-columns:1fr}.pos-price{font-size:14px}.pos-info{padding:9px}}
</style>
@php($q = fn($n) => 'Q '.number_format($n/100,2))
<div class="pos">
<div class="space-y-4">
<div class="pos-row">
<h2 class="text-lg font-semibold">Catálogo <small>({{ $productos->total() }})</small></h2>
<a href="#carrito" class="pos-link">Carrito · {{ array_sum(array_column($carrito,'cantidad')) }} uds.</a>
</div>
<x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
<x-filament::input type="search" aria-label="Buscar producto" placeholder="Buscar por nombre o SKU" wire:model.live.debounce.300ms="buscar"/>
</x-filament::input.wrapper>
<div class="pos-filters">
@foreach($filtros as $campo=>$opciones)
<x-filament::input.wrapper>
<x-filament::input.select wire:model.live="{{ $campo }}" aria-label="{{ $campo }}">
<option value="">{{ ['tipo'=>'Todos los tipos','categoria'=>'Todas las categorías','marca'=>'Todas las marcas'][$campo] }}</option>
@foreach($opciones as $id=>$nombre)<option value="{{ $id }}">{{ $nombre }}</option>@endforeach
</x-filament::input.select>
</x-filament::input.wrapper>
@endforeach
</div>
@if($buscar!=='' || $tipo || $categoria || $marca)<button type="button" class="pos-link" wire:click="limpiar">Limpiar filtros</button>@endif
<div class="pos-grid">
@forelse($productos as $p)
@php($cantidad = $carrito[$p->id]['cantidad'] ?? 0)
<button type="button" class="card" wire:key="prod-{{ $p->id }}" wire:click="agregar({{ $p->id }})" @disabled($p->stock <= $cantidad || $p->precio<=0) aria-label="Agregar {{ $p->nombre }} al carrito">
<div class="pos-img">
@if($foto=$p->foto())<img src="{{ $foto }}" loading="lazy" alt="{{ $p->imagen_alt ?: $p->nombre }}">
@else<x-filament::icon icon="heroicon-o-cube" class="h-12 w-12 text-gray-400" />@endif
<span>{{ $p->stock>0 ? $p->stock.' en stock' : 'Agotado' }}</span>
</div>
<div class="pos-info">
<small>{{ $p->sku }}</small>
<strong>{{ $p->nombre }}</strong>
<div class="pos-price">{{ $q($p->precio) }}
@if($cantidad)<small>{{ $cantidad }} en carrito</small>@elseif($p->stock>0)<x-filament::icon icon="heroicon-m-plus-circle" class="h-6 w-6"/>@endif
</div>
</div>
</button>
@empty
<div class="empty" style="grid-column:1/-1">No se encontraron productos. Prueba otra búsqueda o limpia los filtros.</div>
@endforelse
</div>
@if($productos->hasPages())
<div class="pos-row">
<x-filament::button color="gray" wire:click="$set('pagina',{{ $pagina-1 }})" :disabled="$productos->onFirstPage()">Anterior</x-filament::button>
<small>{{ $pagina }} / {{ $productos->lastPage() }}</small>
<x-filament::button color="gray" wire:click="$set('pagina',{{ $pagina+1 }})" :disabled="!$productos->hasMorePages()">Siguiente</x-filament::button>
</div>
@endif
</div>
<aside class="pos-aside space-y-4" id="carrito" style="scroll-margin-top:80px">
<div class="pos-row"><h2 class="text-lg font-semibold">Carrito</h2>
@if($carrito)<button class="pos-link" type="button" wire:click="vaciar" wire:confirm="¿Vaciar el carrito?">Vaciar</button>@endif</div>
@if($ultima)<a class="pos-link" href="{{ url('admin/comprobante/'.$ultima) }}" target="_blank" rel="noopener">Ver comprobante #{{ $ultima }} ↗</a>@endif
{{ $this->form }}
<div>
@forelse($carrito as $id=>$item)
<div class="line space-y-2" wire:key="linea-{{ $id }}">
<div class="pos-row"><strong style="overflow-wrap:anywhere">{{ $item['nombre'] }}</strong>
<button type="button" title="Quitar producto" aria-label="Quitar {{ $item['nombre'] }}" wire:click="quitar({{ $id }})"><x-filament::icon icon="heroicon-o-trash" class="h-4 w-4 text-gray-400"/></button></div>
<div class="pos-row">
<div class="pos-step"><button type="button" aria-label="Restar unidad" wire:click="restar({{ $id }})">−</button><input type="number" min="1" max="100000" aria-label="Cantidad de {{ $item['nombre'] }}" style="width:58px;background:transparent;text-align:center;border:0;padding:2px;font-size:14px" value="{{ $item['cantidad'] }}" x-on:change="let n=$el.value; $el.value={{ $item['cantidad'] }}; $wire.cantidad({{ $id }}, n)" wire:key="qty-{{ $id }}-{{ $item['cantidad'] }}"><button type="button" aria-label="Agregar unidad" wire:click="agregar({{ $id }})">+</button></div>
<strong>{{ $q($item['precio']*$item['cantidad']) }}</strong>
</div>
</div>
@empty<div class="empty">Selecciona un producto del catálogo para comenzar.</div>@endforelse
</div>
<div class="pos-total">
<div class="pos-row">Total <strong class="text-xl">{{ $q($total) }}</strong></div>
<small>IVA incluido · {{ $q(round($total*12/112)) }}</small>
</div>
@if($cobrar)
<div class="space-y-2">
<div class="pos-row"><label for="abono">Abono (Q)</label><button type="button" class="pos-link" wire:click="completar">Cobrar total</button></div>
<x-filament::input.wrapper><x-filament::input id="abono" type="number" min="0" step="0.01" wire:model.live.debounce.350ms="abono"/></x-filament::input.wrapper>
@error('abono')<div class="err">{{ $message }}</div>@enderror
@if((float)$abono>0)
<x-filament::input.wrapper><x-filament::input.select wire:model="cuenta" aria-label="Destino del pago">@foreach($cuentas as $id=>$nombre)<option value="{{ $id }}">{{ $nombre }}</option>@endforeach</x-filament::input.select></x-filament::input.wrapper>
@error('cuenta')<div class="err">{{ $message }}</div>@enderror
<x-filament::input.wrapper><x-filament::input wire:model="referencia" maxlength="120" placeholder="Referencia de pago" /></x-filament::input.wrapper>
@endif
<div class="pos-row hint">Por cobrar <strong>{{ $q(max(0,$total-round((float)$abono*100))) }}</strong></div>
</div>
@else<p class="hint">La venta quedará pendiente de cobro.</p>@endif
@error('data')<div class="err">{{ $message }}</div>@enderror
<x-filament::button class="w-full" icon="heroicon-o-check-circle" wire:click="vender" wire:loading.attr="disabled" :disabled="!count($carrito)">Registrar venta</x-filament::button>
</aside>
</div>
</x-filament-panels::page>

