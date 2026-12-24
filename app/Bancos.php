<?php

namespace App;

use App\Models\Apunte;
use App\Models\Conciliacion;
use App\Models\Cuenta;
use App\Models\OperacionBancaria;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class Bancos
{
    public const TIPOS = [
        'ingreso' => 'Ingreso', 'egreso' => 'Egreso', 'deposito' => 'Depósito desde caja',
        'retiro' => 'Retiro a caja', 'transferencia' => 'Transferencia', 'gasto' => 'Gasto bancario',
        'comision' => 'Comisión bancaria', 'cheque' => 'Cheque emitido',
    ];

    public static function importe($valor): int
    {
        $s = (string) $valor;

        return str_starts_with($s, '-') ? -Libro::q(substr($s, 1)) : Libro::q($s);
    }

    public static function contrapartidas(string $tipo)
    {
        $q = Cuenta::query();
        if ($tipo === 'transferencia') {
            return $q->where(fn ($q) => $q->where('tipo', 'Banco')->orWhere('codigo', '100'));
        }
        $q->where('tipo', '!=', 'Banco')->where('codigo', '!=', '100');
        if (in_array($tipo, ['gasto', 'comision'], true)) {
            $q->where('tipo', 'Gasto');
        }
        if ($tipo === 'apertura') {
            $q->whereIn('tipo', ['Activo', 'Pasivo', 'Patrimonio']);
        }

        return $q;
    }

    public static function crearCuenta(array $datos): Cuenta
    {
        abort_unless(auth()->user()?->permite('cuentas.crear'), 403);

        return DB::transaction(function () use ($datos) {
            $cuenta = Cuenta::create(collect($datos)->only(['codigo', 'nombre', 'tipo'])->all());
            if ($cuenta->tipo === 'Banco' && self::importe($datos['saldo_inicial'] ?? 0) !== 0) {
                self::registrar(array_merge($datos, [
                    'tipo' => 'apertura', 'cuenta_id' => $cuenta->id, 'importe' => $datos['saldo_inicial'],
                    'referencia' => $datos['referencia'] ?? 'Saldo inicial',
                ]), true);
            }

            return $cuenta;
        });
    }

    public static function registrar(array $datos, bool $apertura = false): OperacionBancaria
    {
        $tipo = $datos['tipo'] ?? '';
        $permiso = $apertura ? 'cuentas.crear' : ($tipo === 'transferencia' ? 'cuentas.transferir' : 'cuentas.movimientos');
        abort_unless(auth()->user()?->permite($permiso), 403);
        Libro::validar($apertura ? $tipo === 'apertura' : isset(self::TIPOS[$tipo]), 'Tipo de operación inválido.');
        $datos['operacion'] ??= (string) Str::uuid();
        $datos['referencia'] = trim($datos['referencia'] ?? '');
        Validator::make($datos, [
            'operacion' => 'required|uuid', 'fecha' => 'required|date_format:Y-m-d|before_or_equal:today',
            'referencia' => 'required|string|max:100', 'cuenta_id' => 'required|integer',
            'cheque' => 'required_if:tipo,cheque|nullable|alpha_dash|max:40',
            'beneficiario' => 'required_if:tipo,cheque|nullable|string|max:120',
            'archivo' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ])->validate();
        $m = self::importe($datos['importe'] ?? 0);
        Libro::validar($apertura ? $m !== 0 : $m > 0, 'Ingresa un importe positivo.');
        $archivo = null;
        try {
            return DB::transaction(function () use ($datos, $tipo, $apertura, $m, &$archivo) {
                $c = Cuenta::lockForUpdate()->findOrFail($datos['cuenta_id']);
                Libro::validar($c->tipo === 'Banco' || ($tipo === 'transferencia' && $c->codigo === '100'), 'Selecciona una cuenta bancaria.');
                Libro::validar(! OperacionBancaria::where('operacion', $datos['operacion'])->exists(), 'Esta operación ya fue registrada.');
                if ($apertura) {
                    Libro::validar(! $c->apuntes()->exists(), 'La cuenta ya tiene movimientos.');
                }
                $contra = in_array($tipo, ['deposito', 'retiro'], true)
                    ? Cuenta::whereCodigo('100')->firstOrFail()
                    : self::contrapartidas($tipo)->find($datos['contra_id'] ?? null);
                Libro::validar($contra && $contra->id !== $c->id, 'Elige una contrapartida válida y distinta del origen.');
                $cheque = $tipo === 'cheque' ? Str::upper(trim($datos['cheque'])) : null;
                if ($cheque !== null) {
                    Libro::validar(! OperacionBancaria::whereCuentaId($c->id)->whereCheque($cheque)->exists(), 'Este cheque ya está registrado en la cuenta.');
                }
                $neto = in_array($tipo, ['ingreso', 'deposito', 'apertura'], true) ? $m : -$m;
                $nombre = $apertura ? 'Apertura bancaria' : self::TIPOS[$tipo];
                $concepto = $nombre.($cheque ? ' #'.$cheque : '').' · '.$datos['referencia'];
                $partida = Libro::asiento($concepto, [[$c->codigo, $neto], [$contra->codigo, -$neto]], $datos['fecha']);
                $op = OperacionBancaria::create([
                    'cuenta_id' => $c->id, 'partida_id' => $partida->id, 'operacion' => $datos['operacion'],
                    'tipo' => $tipo, 'referencia' => $datos['referencia'], 'cheque' => $cheque,
                    'beneficiario' => $cheque ? trim($datos['beneficiario']) : null,
                ]);
                if (! empty($datos['archivo'])) {
                    $archivo = self::guardar($datos['archivo']);
                    $op->update(['archivo' => $archivo]);
                }

                return $op;
            });
        } catch (Throwable $e) {
            if ($archivo) {
                Storage::disk('local')->delete($archivo);
            }
            throw $e;
        }
    }

    public static function adjuntar(Apunte $apunte, UploadedFile $archivo): void
    {
        abort_unless(auth()->user()?->permite('cuentas.movimientos') && $apunte->cuenta->tipo === 'Banco', 403);
        Validator::make(compact('archivo'), ['archivo' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120'])->validate();
        $path = null;
        try {
            DB::transaction(function () use ($apunte, $archivo, &$path) {
                $p = $apunte->partida()->lockForUpdate()->firstOrFail();
                $op = $p->operacionBancaria()->firstOrCreate([], [
                    'cuenta_id' => $apunte->cuenta_id, 'operacion' => (string) Str::uuid(), 'tipo' => 'asiento',
                    'referencia' => mb_substr($p->concepto, 0, 100),
                ]);
                Libro::validar(! $op->archivo, 'La partida ya tiene un comprobante.');
                $path = self::guardar($archivo);
                $op->update(['archivo' => $path]);
            });
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
    }

    private static function guardar(UploadedFile $file): string
    {
        $path = $file->store('bancos', 'local');
        Libro::validar((bool) $path, 'No se pudo guardar el comprobante.');

        return $path;
    }

    public static function pendientes($cuenta, $corte)
    {
        return Apunte::where('cuenta_id', $cuenta)->whereNull('conciliacion_id')
            ->whereHas('partida', fn ($q) => $q->where('fecha', '<=', $corte));
    }

    public static function conciliar(array $datos): Conciliacion
    {
        abort_unless(auth()->user()?->permite('cuentas.conciliar'), 403);
        Validator::make($datos, [
            'cuenta_id' => 'required|integer', 'corte' => 'required|date_format:Y-m-d|before_or_equal:today',
            'extracto' => 'required', 'referencia' => 'required|string|max:100',
            'lineas' => 'array', 'lineas.*' => 'integer|distinct',
        ])->validate();

        return DB::transaction(function () use ($datos) {
            $c = Cuenta::where('tipo', 'Banco')->lockForUpdate()->findOrFail($datos['cuenta_id']);
            $ultimo = $c->conciliaciones()->latest('corte')->first();
            Libro::validar(! $ultimo || $datos['corte'] > $ultimo->corte, 'El corte debe ser posterior al último conciliado.');
            $ids = $datos['lineas'] ?? [];
            $lineas = self::pendientes($c->id, $datos['corte'])->whereKey($ids)->lockForUpdate()->get();
            Libro::validar(count($ids) === $lineas->count(), 'La selección cambió. Vuelve a revisar el extracto.');
            $anterior = $ultimo->extracto ?? 0;
            $extracto = self::importe($datos['extracto']);
            Libro::validar($extracto === $anterior + $lineas->sum('debe') - $lineas->sum('haber'), 'La diferencia debe ser cero para conciliar.');
            $libros = $c->apuntes()->whereHas('partida', fn ($q) => $q->where('fecha', '<=', $datos['corte']))->sum(DB::raw('debe - haber'));
            $registro = $c->conciliaciones()->create([
                'corte' => $datos['corte'], 'anterior' => $anterior, 'extracto' => $extracto, 'libros' => $libros,
                'referencia' => $datos['referencia'], 'user_id' => auth()->id(),
            ]);
            Apunte::whereKey($ids)->update(['conciliacion_id' => $registro->id]);

            return $registro;
        });
    }
}
