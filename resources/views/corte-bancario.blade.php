<div class="space-y-4">
@forelse($lineas as $linea)
    <div>
        <strong>{{ $linea->partida->fecha }} · #{{ $linea->partida_id }} · Q {{ number_format(($linea->debe-$linea->haber)/100,2) }}</strong>
        <p>{{ $linea->partida->concepto }}</p>
    </div>
@empty
    <p>Sin movimientos en este corte.</p>
@endforelse
</div>
