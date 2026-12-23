<?php

namespace App;

use App\Models\Cuenta;
use App\Models\Movimiento;
use App\Models\Partida;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;

class RevertirVenta
{
    // Las ventas anteriores a la migración no guardaban la clave de la venta en el kardex y el diario.
    public static function originales(Venta $v): array
    {
        $check = fn ($ok) => Libro::validar($ok, "Venta #$v->id: no coinciden el detalle, el kardex, los pagos o las partidas. Revisa los registros antes de anular.");
        $ligada = Movimiento::where('venta_id', $v->id)->exists();
        $movs = Movimiento::whereNull('reversa_de')->when($ligada, fn ($q) => $q->where('venta_id', $v->id), fn ($q) => $q->whereNull('venta_id')->where('motivo', "Venta #$v->id"))->orderBy('producto_id')->orderBy('id')->lockForUpdate()->get();
        $detalles = $v->detalles()->get();
        $pagos = $v->pagos()->whereNull('reversa_de')->lockForUpdate()->get();
        $check($movs->isNotEmpty() && $v->total == $detalles->sum('importe') && $v->total - $v->saldo == $pagos->sum('importe'));
        $check($movs->groupBy('producto_id')->map(fn ($g) => -$g->sum('unidades'))->sortKeys()->all() == $detalles->groupBy('producto_id')->map(fn ($g) => $g->sum('cantidad'))->sortKeys()->all());
        $cuentas = Cuenta::pluck('id', 'codigo');
        $esperadas = [];
        $esperadas[] = ["Venta #$v->id", [$cuentas['110'] => $v->total, $cuentas['400'] => $v->iva - $v->total, $cuentas['210'] => -$v->iva]];
        foreach ($movs as $m) {
            $check($m->unidades < 0 && $m->importe <= 0);
            if ($m->importe) {
                $esperadas[] = ["Kardex #$m->id · % · Venta #$v->id", [$cuentas['120'] => $m->importe, $cuentas['500'] => -$m->importe]];
            }
        }
        foreach ($pagos as $p) {
            $check($p->importe > 0);
            $esperadas[] = ["Cobro #$p->id · venta #$v->id", [$p->cuenta_id => $p->importe, $cuentas['110'] => -$p->importe]];
        }
        $partidas = [];
        foreach ($esperadas as [$texto,$montos]) {
            $q = Partida::with('apuntes')->whereNull('reversa_de')->where(fn ($b) => $b->where('venta_id', $v->id)->when(! $ligada, fn ($b) => $b->orWhereNull('venta_id')));
            $rows = $q->where('concepto', str_starts_with($texto, 'Kardex') ? 'like' : '=', $texto)->lockForUpdate()->get();
            $check($rows->count() === 1);
            $partida = $rows->first();
            $netos = $partida->apuntes->mapWithKeys(fn ($a) => [$a->cuenta_id => $a->debe - $a->haber])->all();
            $check(! isset($partidas[$partida->id]) && count($netos) === $partida->apuntes->count() && $netos == array_filter($montos));
            $partidas[$partida->id] = $partida;
        }
        if ($ligada) {
            $check(Partida::where('venta_id', $v->id)->count() === count($partidas));
        } else {
            foreach ($movs as $m) {
                $m->update(['venta_id' => $v->id]);
            }
            foreach ($partidas as $p) {
                $p->update(['venta_id' => $v->id]);
            }
        }

        return [$movs, $pagos, $partidas];
    }

    public static function aplicar(int $id): void
    {
        abort_unless(auth()->user()?->permite('ventas.anular'), 403);
        DB::transaction(function () use ($id) {
            $v = Venta::lockForUpdate()->findOrFail($id);
            if ($v->estado === Venta::ANULADA) {
                return;
            }
            $a = $v->anulacion()->firstOrFail();
            Libro::validar($v->estado === Venta::CONFIRMADA && $a->estado === 'confirmada' && $a->respuesta && $a->confirmada_at, 'Falta la confirmación de Tekra.');
            [$movs,$pagos,$partidas] = self::originales($v);
            foreach ($movs as $mov) {
                $p = Producto::lockForUpdate()->findOrFail($mov->producto_id);
                $p->stock -= $mov->unidades;
                $p->valor -= $mov->importe;
                $p->save();
                $p->movimientos()->create(['reversa_de' => $mov->id, 'venta_id' => $id, 'unidades' => -$mov->unidades, 'importe' => -$mov->importe, 'motivo' => "Anulación venta #$id · salida #$mov->id"]);
            }
            foreach ($pagos as $p) {
                $v->pagos()->create(['reversa_de' => $p->id, 'cuenta_id' => $p->cuenta_id, 'importe' => -$p->importe, 'referencia' => "Anulación venta #$id · pago #$p->id"]);
            }
            foreach ($partidas as $p) {
                $r = Partida::create(['reversa_de' => $p->id, 'venta_id' => $id, 'fecha' => $a->confirmada_at->toDateString(), 'concepto' => "Anulación venta #$id · reversión partida #$p->id", 'usuario' => auth()->id()]);
                foreach ($p->apuntes as $linea) {
                    $r->apuntes()->create(['cuenta_id' => $linea->cuenta_id, 'debe' => $linea->haber, 'haber' => $linea->debe]);
                }
            }
            $a->update(['estado' => 'aplicada', 'aplicada_at' => now()]);
            $v->update(['estado' => Venta::ANULADA, 'saldo' => 0, 'fel_aviso' => null]);
        }, 3);
    }
}
