<?php

namespace App\Filament;

use App\Bancos;
use App\Models\Cuenta;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Illuminate\Support\Str;

class FormBanco
{
    public static function tipos(): array
    {
        return array_filter(Bancos::TIPOS, fn ($tipo) => auth()->user()->permite($tipo === 'transferencia' ? 'cuentas.transferir' : 'cuentas.movimientos'), ARRAY_FILTER_USE_KEY);
    }

    public static function cuentas(bool $caja = false): array
    {
        return Cuenta::where('tipo', 'Banco')->when($caja, fn ($q) => $q->orWhere('codigo', '100'))->orderBy('codigo')->get()
            ->mapWithKeys(fn ($c) => [$c->id => "$c->codigo · $c->nombre"])->all();
    }

    public static function archivo(): FileUpload
    {
        return FileUpload::make('archivo')->label('Comprobante')->storeFiles(false)->maxSize(5120)
            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])->helperText('PDF, JPG o PNG de hasta 5 MB.')->columnSpanFull();
    }

    public static function campos(string $modo = 'nuevo', ?int $origen = null): array
    {
        $apertura = $modo === 'apertura';
        $campos = [Hidden::make('operacion')->default(fn () => (string) Str::uuid())];
        if ($modo === 'nuevo') {
            $campos[] = Select::make('tipo')->label('Movimiento')->required()->options(fn () => self::tipos())->live()
                ->afterStateUpdated(function (Set $set) {
                    $set('contra_id', null);
                    $set('cuenta_id', null);
                });
            $campos[] = Select::make('cuenta_id')->label('Cuenta de origen o banco')->required()->searchable()->live()
                ->options(fn (Get $get) => self::cuentas($get('tipo') === 'transferencia'))->afterStateUpdated(fn (Set $set) => $set('contra_id', null));
        }
        $campos[] = DatePicker::make('fecha')->default(today())->maxDate(today())->required();
        if (! $apertura) {
            $campos[] = TextInput::make('importe')->label('Importe (Q)')->numeric()->minValue(0.01)->maxValue(999999999.99)->step(0.01)->required();
        }
        $tipo = fn (Get $get) => $modo === 'nuevo' ? ($get('tipo') ?? '') : $modo;
        $campos[] = Select::make('contra_id')->label(fn (Get $get) => $tipo($get) === 'transferencia' ? 'Destino' : 'Contrapartida contable')
            ->searchable()->required()->visible(fn (Get $get) => ! in_array($tipo($get), ['deposito', 'retiro'], true))
            ->options(fn (Get $get) => Bancos::contrapartidas($tipo($get))->whereKeyNot($origen ?? $get('cuenta_id') ?? 0)
                ->orderBy('codigo')->get()->mapWithKeys(fn ($c) => [$c->id => "$c->codigo · $c->nombre"]))
            ->helperText($apertura ? 'Selecciona la cuenta que corresponde al origen del saldo. Usa Capital solo si es un aporte.' : null);
        if ($modo === 'nuevo') {
            $campos[] = TextInput::make('cheque')->label('Número de cheque')->alphaDash()->required()->maxLength(40)->visible(fn (Get $get) => $get('tipo') === 'cheque');
            $campos[] = TextInput::make('beneficiario')->required()->maxLength(120)->visible(fn (Get $get) => $get('tipo') === 'cheque');
        }
        $campos[] = TextInput::make('referencia')->label('Concepto o referencia')->required()->maxLength(100)->default($apertura ? 'Saldo inicial' : null);
        $campos[] = self::archivo();

        return $campos;
    }

    public static function conciliar(): array
    {
        $reset = fn (Set $set) => $set('lineas', []);

        return [
            Select::make('cuenta_id')->label('Banco')->options(fn () => self::cuentas())->required()->searchable()->live()->afterStateUpdated($reset),
            DatePicker::make('corte')->label('Fecha de corte')->maxDate(today())->default(today())->required()->live()->afterStateUpdated($reset),
            TextInput::make('referencia')->label('Referencia del extracto')->required()->maxLength(100),
            TextInput::make('extracto')->label('Saldo final del extracto (Q)')->numeric()->step(.01)->required()->live(onBlur: true),
            CheckboxList::make('lineas')->label('Marca únicamente los movimientos que aparecen en el extracto')->columnSpanFull()->live()->searchable()
                ->options(function (Get $get) {
                    if (! $get('cuenta_id') || ! $get('corte')) {
                        return [];
                    }

                    return Bancos::pendientes($get('cuenta_id'), $get('corte'))->with('partida')->get()->sortBy('partida.fecha')
                        ->mapWithKeys(fn ($a) => [$a->id => $a->partida->fecha.' · #'.$a->partida_id.' · Q '.number_format(($a->debe - $a->haber) / 100, 2).' · '.$a->partida->concepto]);
                }),
            Placeholder::make('resumen')->label('Verificación del corte')->columnSpanFull()->content(function (Get $get) {
                $c = Cuenta::where('tipo', 'Banco')->find($get('cuenta_id'));
                if (! $c || ! $get('corte')) {
                    return 'Elige una cuenta y la fecha del extracto.';
                }
                $prev = $c->conciliaciones()->latest('corte')->first();
                $apuntes = Bancos::pendientes($c->id, $get('corte'))->whereKey($get('lineas') ?? [])->get();
                $neto = $apuntes->sum('debe') - $apuntes->sum('haber');
                $saldo = ($prev->extracto ?? 0) + $neto;
                $q = fn ($m) => 'Q '.number_format($m / 100, 2);

                return 'Anterior '.($prev?->corte ?? '').' · '.$q($prev->extracto ?? 0).'  |  Marcados '.$q($neto).'  |  Calculado '.$q($saldo).'  |  Diferencia '.$q(round((float) $get('extracto') * 100) - $saldo);
            }),
        ];
    }
}
