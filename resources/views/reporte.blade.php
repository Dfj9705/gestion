<x-filament-panels::page>
<style>.ledger{width:100%;font-size:.9rem}.ledger td,.ledger th{padding:.8rem;text-align:left;border-bottom:1px solid #8883}.ledger td:last-child,.ledger th:last-child{text-align:right}.ledger th{background:#8881}.ledger tr:hover{background:#8881}@media print{.fi-sidebar,.fi-topbar,.fi-header,.fi-btn,form{display:none!important}.fi-main-ctn{padding:0!important}.ledger td{padding:4px}}</style>
<x-filament::section><div class="space-y-4">
<h1 class="text-xl font-bold">{{ $tipo }}</h1><form style="display:flex;flex-wrap:wrap;gap:12px;align-items:end"><label>Reporte<x-filament::input.wrapper><x-filament::input.select name="tipo">@foreach($tipos as $t)<option @selected($tipo===$t)>{{ $t }}</option>@endforeach</x-filament::input.select></x-filament::input.wrapper></label>
<label>Desde<x-filament::input.wrapper><x-filament::input type="date" name="desde" required :value="$desde"/></x-filament::input.wrapper></label><label>Hasta<x-filament::input.wrapper><x-filament::input type="date" name="hasta" required :value="$hasta"/></x-filament::input.wrapper></label>
<label>Cuenta<x-filament::input.wrapper><x-filament::input.select name="cuenta"><option value="">Mayor y bancos · Todas</option>@foreach($cuentas as $c)<option value="{{ $c->id }}" @selected(request('cuenta')==$c->id)>{{ $c->nombre }}</option>@endforeach</x-filament::input.select></x-filament::input.wrapper></label>
<x-filament::button type="submit">Consultar</x-filament::button><x-filament::button color="gray" type="button" onclick="print()">Imprimir / PDF</x-filament::button></form>
<p>GTQ · {{ $tipo==='Balance general'?'Al cierre del':$desde.' al' }} {{ $hasta }} · Saldos deudores positivos en libros</p>
@if($tipo==='Flujo de efectivo')Inicial {{ $money($caja) }} · Cambio neto {{ $money($flujo) }} · Final {{ $money($caja+$flujo) }}@endif
<div style="overflow:auto"><table class="ledger"><tr>@foreach($heads as $h)<th>{{ $h }}</th>@endforeach</tr>@forelse($rows as $row)<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@empty<tr><td>Sin movimientos en el período</td></tr>@endforelse</table></div>
</div></x-filament::section></x-filament-panels::page>
