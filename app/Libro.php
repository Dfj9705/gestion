<?php

namespace App;

use App\Models\Cliente;
use App\Models\Cuenta;
use App\Models\Partida;
use App\Models\Producto;
use App\Models\Venta;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Libro
{
    public static function validar($ok, $mensaje)
    {
        if (! $ok) {
            if (request()->hasHeader('X-Livewire')) {
                Notification::make()->danger()->title($mensaje)->send();
            }
            throw ValidationException::withMessages(['data' => $mensaje]);
        }
    }

    public static function q($v)
    {
        self::validar(preg_match('/^\d{1,9}(\.\d{1,2})?$/D', (string) $v), 'Importe inválido');

        return (int) round($v * 100);
    }

    public static function asiento($texto, $lineas, $fecha = null, ?int $ventaId = null)
    {
        return DB::transaction(function () use ($texto, $lineas, $fecha, $ventaId) {
            self::validar(array_sum(array_column($lineas, 1)) === 0 && count($lineas) >= 2, 'La partida debe cuadrar.');
            $p = Partida::create(['venta_id' => $ventaId, 'fecha' => $fecha ?? today()->toDateString(), 'concepto' => $texto, 'usuario' => auth()->id() ?? 0]);
            foreach ($lineas as [$codigo,$m]) {
                self::validar(is_int($m) && $m !== 0, 'Cada renglón necesita un importe distinto de cero.');
                $c = Cuenta::where('codigo', $codigo)->firstOrFail();
                $p->apuntes()->create(['cuenta_id' => $c->id, 'debe' => max(0, $m), 'haber' => max(0, -$m)]);
            }

            return $p;
        });
    }

    public static function mover($id, $n, $motivo, $costo = null, $contra = '200', ?int $ventaId = null)
    {
        return DB::transaction(function () use ($id, $n, $motivo, $costo, $contra, $ventaId) {
            $p = Producto::lockForUpdate()->findOrFail($id);
            self::validar(is_int($n) && $n !== 0 && abs($n) <= 100000 && $p->stock + $n >= 0, "Cantidad inválida o stock insuficiente para $p->nombre.");
            $v = $n > 0 ? $n * self::q($costo) : (int) round($p->valor * $n / $p->stock);
            self::validar($n < 0 || $v > 0, 'Indica un costo positivo.');
            $p->stock += $n;
            $p->valor += $v;
            $p->save();
            $mov = $p->movimientos()->create(['venta_id' => $ventaId, 'unidades' => $n, 'importe' => $v, 'motivo' => $motivo]);
            if ($v) {
                self::asiento("Kardex #$mov->id · $p->sku · ".mb_substr($motivo, 0, 120), [['120', $v], [$contra, -$v]], null, $ventaId);
            }
        });
    }

    public static function vender($d)
    {
        return DB::transaction(function () use ($d) {
            $cliente = Cliente::findOrFail($d['cliente_id']);
            $v = $cliente->ventas()->create(['operacion_pos' => $d['operacion_pos'] ?? null, 'estado' => 'Pendiente', 'receptor' => $cliente->only('nombre', 'nit', 'direccion')]);
            foreach ($d['items'] as $i) {
                $p = Producto::lockForUpdate()->findOrFail($i['producto_id']);
                self::validar(! isset($i['precio']) || (int) $p->precio === (int) $i['precio'], "Cambió el precio de $p->nombre. Retira el producto y vuelve a agregarlo.");
                $n = filter_var($i['cantidad'], FILTER_VALIDATE_INT);
                self::validar($n > 0 && $p->precio > 0, 'Cantidad o precio inválido.');
                self::mover($p->id, -$n, "Venta #$v->id", null, '500', $v->id);
                $m = $n * $p->precio;
                $v->detalles()->create(['producto_id' => $p->id, 'descripcion' => $p->nombre, 'cantidad' => $n, 'precio' => $p->precio, 'importe' => $m]);
                $v->total += $m;
            }
            self::validar($v->total > 0, 'Agrega productos.');
            $v->saldo = $v->total;
            $v->iva = (int) round($v->total * 12 / 112);
            $v->save();
            $l = [['110', $v->total], ['400', $v->iva - $v->total]];
            if ($v->iva) {
                $l[] = ['210', -$v->iva];
            }
            self::asiento("Venta #$v->id", $l, null, $v->id);
            if (self::q($d['abono'] ?? 0)) {
                self::cobrar($v->id, $d);
            }

            return $v->fresh();
        });
    }

    public static function cobrar($id, $d)
    {
        DB::transaction(function () use ($id, $d) {
            $v = Venta::lockForUpdate()->findOrFail($id);
            self::validar($v->admiteCobros(), 'Esta venta no admite cobros.');
            $c = Cuenta::where(fn ($q) => $q->where('codigo', '100')->orWhere('tipo', 'Banco'))->findOrFail($d['cuenta_id']);
            $m = self::q($d['abono']);
            self::validar($m > 0 && $m <= $v->saldo, 'El abono debe ser positivo y no superar el saldo.');
            $p = $v->pagos()->create(['cuenta_id' => $c->id, 'importe' => $m, 'referencia' => ($d['referencia'] ?? null) ?: 'POS']);
            $v->saldo -= $m;
            $v->save();
            self::asiento("Cobro #$p->id · venta #$id", [[$c->codigo, $m], ['110', -$m]], null, $v->id);
        });
    }
}
