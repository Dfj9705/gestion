<style>
body { color:#173448; font-size:10pt }
h1 { color:#08665f; font-size:19pt; margin:0 0 6pt }
p { margin:0 0 12pt }
table { border-collapse:collapse; width:100%; font-size:9pt }
th, td { padding:6pt; border-bottom:1px solid #d7e4e5; text-align:left }
th { background:#08665f; color:white }
.num { text-align:right; white-space:nowrap }
.total { background:#e1f3ef; font-weight:bold }
</style>
<h1>{{ $tipo }}</h1>
<p>{{ $tipo === 'Balance general' ? 'Al cierre del' : $desde.' al' }} {{ $hasta }} · Quetzales (GTQ)</p>
@if(in_array($tipo, ['Mayor', 'Bancos']) && request('cuenta'))
    <p>Cuenta · {{ $cuentas->get(request('cuenta'))?->nombre ?? 'Sin coincidencia' }}</p>
@endif
@if($tipo === 'Flujo de efectivo')
    <p>Inicial {{ $money($caja) }} · Cambio neto {{ $money($flujo) }} · Final {{ $money($caja + $flujo) }}</p>
@endif
@php($inicioImportes = count($heads) === 7 ? 4 : 1)
<table>
<thead><tr>
@foreach($heads as $i => $head)
    <th class="{{ $i >= $inicioImportes ? 'num' : '' }}">{{ $head }}</th>
@endforeach
</tr></thead>
<tbody>
@forelse($rows as $row)
    <tr class="{{ in_array($row[0], ['Activo total', 'Pasivo + patrimonio con resultados', 'Resultado neto', 'Total', 'Final']) ? 'total' : '' }}">
    @foreach($row as $i => $cell)
        <td class="{{ $i >= $inicioImportes ? 'num' : '' }}">{{ $cell }}</td>
    @endforeach
    </tr>
@empty
    <tr><td colspan="{{ count($heads) }}">Sin movimientos en el período</td></tr>
@endforelse
</tbody>
</table>
