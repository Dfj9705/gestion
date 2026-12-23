<?php

namespace App;

use App\Models\Apunte;
use App\Models\Cuenta;

class Reporte
{
    public const TIPOS = ['Balance general', 'Resultados', 'Comprobación', 'Diario', 'Mayor', 'Caja', 'Bancos', 'Flujo de efectivo', 'Cambios en patrimonio'];

    public function __invoke()
    {
        $d = request()->validate(['desde' => 'nullable|date_format:Y-m-d', 'hasta' => 'required_with:desde|date_format:Y-m-d|after_or_equal:desde', 'tipo' => 'nullable|string', 'cuenta' => 'nullable|integer']);
        $desde = $d['desde'] ?? '1900-01-01';
        $hasta = $d['hasta'] ?? today()->toDateString();
        $tipos = self::TIPOS;
        $tipo = $d['tipo'] ?? $tipos[0];
        abort_unless(in_array($tipo, $tipos, true), 422);
        $cuentas = Cuenta::orderBy('codigo')->get()->keyBy('id');
        $rows = [];
        $tot = [];
        $inicio = [];
        $debe = [];
        $haber = [];
        $antes = [];
        $caja = 0;
        $flujo = 0;
        $pat = 0;
        $pat0 = 0;
        $money = fn ($x) => number_format($x / 100, 2);
        $heads = ['Cuenta', 'Saldo Q'];
        foreach (Apunte::join('partidas', 'partidas.id', '=', 'apuntes.partida_id')->where('fecha', '<=', $hasta)->orderBy('fecha')->orderBy('partida_id')->select('apuntes.*', 'fecha', 'concepto')->cursor() as $a) {
            $id = $a->cuenta_id;
            $c = $cuentas[$id];
            $v = $a->debe - $a->haber;
            $cash = $c->codigo === '100' || $c->tipo === 'Banco';
            $tot[$id] = ($tot[$id] ?? 0) + $v;
            if ($a->fecha < $desde) {
                $antes[$id] = $tot[$id];
                if ($cash) {
                    $caja += $v;
                }

                continue;
            }
            $debe[$id] = ($debe[$id] ?? 0) + $a->debe;
            $haber[$id] = ($haber[$id] ?? 0) + $a->haber;
            if ($cash) {
                $flujo += $v;
            }
            if (in_array($tipo, ['Diario', 'Mayor', 'Caja', 'Bancos', 'Flujo de efectivo'])) {
                if ($tipo === 'Caja' && $c->codigo !== '100' || $tipo === 'Bancos' && $c->tipo !== 'Banco' || $tipo === 'Flujo de efectivo' && ! $cash || in_array($tipo, ['Mayor', 'Bancos']) && ! empty($d['cuenta']) && $id != $d['cuenta']) {
                    continue;
                }
                $rows[] = [$a->fecha, $a->partida_id, "$c->codigo $c->nombre", $a->concepto, $money($a->debe), $money($a->haber), $money($tot[$id])];
            }
        }
        $res = 0;
        $acum = 0;
        $act = 0;
        $pas = 0;
        foreach ($cuentas as $id => $c) {
            $n = "$c->codigo $c->nombre";
            $s = $tot[$id] ?? 0;
            $i = $antes[$id] ?? 0;
            $resultado = in_array($c->tipo, ['Ingreso', 'Gasto']);
            if ($resultado) {
                $res -= $s - $i;
                $acum -= $s;
            }
            if ($resultado || $c->tipo === 'Patrimonio') {
                $pat -= $s;
                $pat0 -= $i;
            }
            if (in_array($c->tipo, ['Activo', 'Banco'])) {
                $act += $s;
            }
            if ($c->tipo === 'Pasivo') {
                $pas -= $s;
            }
            if ($tipo === 'Balance general' && ! $resultado) {
                $rows[] = [$c->tipo.' · '.$n, $money(in_array($c->tipo, ['Pasivo', 'Patrimonio']) ? -$s : $s)];
            }
            if ($tipo === 'Resultados' && $resultado) {
                $rows[] = [$n, $money($i - $s)];
            }
            if ($tipo === 'Comprobación') {
                $rows[] = [$n, $money($i), $money($debe[$id] ?? 0), $money($haber[$id] ?? 0), $money($s)];
            }
        }
        if ($tipo === 'Balance general') {
            $rows = array_merge($rows, [['Resultados acumulados', $money($acum)], ['Activo total', $money($act)], ['Pasivo + patrimonio con resultados', $money($pas + $pat)]]);
        } elseif ($tipo === 'Resultados') {
            $rows[] = ['Resultado neto', $money($res)];
        } elseif ($tipo === 'Cambios en patrimonio') {
            $rows = [['Inicial', $money($pat0)], ['Resultado', $money($res)], ['Otros movimientos', $money($pat - $pat0 - $res)], ['Final', $money($pat)]];
        } elseif ($tipo === 'Comprobación') {
            $heads = ['Cuenta', 'Inicial', 'Debe', 'Haber', 'Final'];
            $rows[] = ['Total', '', $money(array_sum($debe)), $money(array_sum($haber)), $money(array_sum($tot))];
        } else {
            $heads = ['Fecha', 'Nº', 'Cuenta', 'Concepto', 'Debe', 'Haber', 'Saldo por cuenta'];
        }

        return compact('tipo', 'tipos', 'desde', 'hasta', 'heads', 'rows', 'cuentas', 'caja', 'flujo', 'money');
    }
}
