<x-filament-panels::page>
<style>.ledger{width:100%;font-size:.9rem}.ledger td,.ledger th{padding:.8rem;text-align:left;border-bottom:1px solid #8883}.ledger td:last-child,.ledger th:last-child{text-align:right}.ledger th{background:#8881}.ledger tr:hover{background:#8881}@media print{.fi-sidebar,.fi-topbar,.fi-header,.fi-btn,form{display:none!important}.fi-main-ctn{padding:0!important}.ledger td{padding:4px}}</style>
<x-filament::section><div class="space-y-4">
<h1 class="text-xl font-bold">Venta #{{ $venta->id }}</h1>
@if($venta->anulacion?->confirmada_at)
<x-filament::button tag="a" href="/anulacion/{{ $venta->id }}/pdf?descargar=1">Descargar PDF de anulación</x-filament::button>
@if($venta->anulacion->pdf_tekra)<x-filament::button tag="a" href="/anulacion/{{ $venta->id }}/original" target="_blank">Ver anulación de Tekra</x-filament::button>@endif
<div class="text-lg font-bold">FACTURA ANULADA</div><p>Motivo de anulación · {{ $venta->anulacion->motivo }}</p>
<x-filament::button tag="a" href="/anulacion/{{ $venta->id }}/xml">Descargar XML de anulación</x-filament::button>
@endif
<p>Comprobante interno · {{ $venta->created_at }}</p>
{{ $venta->receptor['nombre'] }} · NIT {{ $venta->receptor['nit'] }} · {{ $venta->receptor['direccion'] }}
<div style="overflow:auto"><table class="ledger"><tr><th>Producto</th><th>Unidades</th><th>Precio Q</th><th>Total Q</th></tr>
@foreach($venta->detalles as $d)<tr><td>{{ $d->descripcion }}</td><td>{{ $d->cantidad }}</td><td>{{ number_format($d->precio/100,2) }}</td><td>{{ number_format($d->importe/100,2) }}</td></tr>@endforeach</table></div>
<h3>Total Q {{ number_format($venta->total/100,2) }} · IVA incluido Q {{ number_format($venta->iva/100,2) }}</h3>
@foreach($venta->pagos as $p)<p>{{ $p->reversa_de ? 'Reversión' : 'Cobro' }} · {{ $p->created_at }} · {{ $p->cuenta->nombre }} · Q {{ number_format($p->importe/100,2) }}</p>@endforeach
<p>Saldo Q {{ number_format($venta->saldo/100,2) }} · FEL {{ $venta->estado_fel }} {{ $venta->uuid }}</p>
<x-filament::button color="gray" onclick="print()">Imprimir</x-filament::button> @if($venta->uuid && $venta->xml)
<x-filament::button tag="a" href="/factura/{{ $venta->id }}" target="_blank">Ver factura PDF</x-filament::button>
<x-filament::button tag="a" color="gray" href="/factura/{{ $venta->id }}?descargar=1">Descargar factura</x-filament::button>
@endif
@if($venta->fel_pdf && $venta->uuid)<x-filament::button tag="a" href="/pdf/{{ $venta->id }}">Descargar PDF de Tekra</x-filament::button>@endif
@if($venta->aviso_receptor)<p>{{ $venta->aviso_receptor }}</p>@endif
@if($venta->fel_aviso)<p>{{ $venta->fel_aviso }}</p>@endif
@if($venta->xml)<x-filament::button tag="a" href="/xml/{{ $venta->id }}">{{ $venta->uuid ? 'Descargar XML certificado' : 'Descargar XML local' }}</x-filament::button>@endif
</div></x-filament::section></x-filament-panels::page>
