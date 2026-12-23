<?php

namespace App\Filament\Resources;

use App\AnularVenta;
use App\CertificarVenta;
use App\EntornoFel;
use App\Filament\Pages\PuntoVenta;
use App\FormCliente;
use App\Libro;
use App\Models\Cliente;
use App\Models\Cuenta;
use App\Models\Producto;
use App\Models\Venta;
use App\TekraDemo;
use Filament\Forms\Components\Placeholder as P;
use Filament\Forms\Components\Repeater as R;
use Filament\Forms\Components\Select as S;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput as T;
use Filament\Forms\Form;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn as C;
use Filament\Tables\Table;

class VentaResource extends \Filament\Resources\Resource
{
    use ConPermisos;

    protected static string $modulo = 'ventas';

    protected static ?string $model = Venta::class;

    protected static ?string $modelLabel = 'venta';

    protected static ?string $pluralModelLabel = 'Ventas y POS';

    protected static ?string $navigationGroup = 'Ventas';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Historial de ventas';

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    public static function form(Form $form): Form
    {
        return $form->schema([S::make('cliente_id')->label('Cliente')->options(fn () => Cliente::pluck('nombre', 'id'))->searchable()->required()->createOptionAction(fn ($action) => $action->visible(fn () => auth()->user()->permite('clientes.crear')))->createOptionForm(FormCliente::campos())->createOptionUsing(function ($data) {
            abort_unless(auth()->user()->permite('clientes.crear'), 403);

            return Cliente::create($data)->id;
        }),
            R::make('items')->label('Carrito')->schema([S::make('producto_id')->label('Producto')->options(fn () => Producto::where('stock', '>', 0)->get()->mapWithKeys(fn ($p) => [$p->id => "$p->sku · $p->nombre · Q".number_format($p->precio / 100, 2)." ($p->stock disponibles)"]))->searchable()->required()->columnSpan(2), T::make('cantidad')->integer()->minValue(1)->maxValue(100000)->default(1)->required()])->columns(3)->live(onBlur: true)->addActionLabel('Agregar producto')->required()->minItems(1)->columnSpanFull(),
            P::make('total')->label('Total con IVA')->content(function ($get) {
                $sum = 0;
                foreach ($get('items') ?? [] as $i) {
                    $sum += (int) ($i['cantidad'] ?? 0) * (Producto::find($i['producto_id'] ?? null)?->precio ?? 0);
                }

                return 'Q '.number_format($sum / 100, 2);
            }), T::make('abono')->visible(fn () => auth()->user()->permite('ventas.cobrar'))->label('Abono (Q)')->numeric()->step(.01)->minValue(0)->maxValue(9999999)->default(0)->required(), S::make('cuenta_id')->visible(fn () => auth()->user()->permite('ventas.cobrar'))->label('Destino')->options(fn () => Cuenta::where('codigo', '100')->orWhere('tipo', 'Banco')->pluck('nombre', 'id'))->default(fn () => Cuenta::where('codigo', '100')->value('id'))->required(), T::make('referencia')->visible(fn () => auth()->user()->permite('ventas.cobrar'))->maxLength(120)]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->columns([C::make('id'), C::make('created_at')->dateTime()->label('Fecha'), C::make('cliente.nombre')->label('Cliente')->searchable(), C::make('total')->money('GTQ', 100), C::make('saldo')->money('GTQ', 100), C::make('estado')->formatStateUsing(fn ($record) => $record->estado_fel)->badge()->description(fn ($record) => $record->fel_aviso)->wrap(), C::make('uuid')->searchable()])->headerActions([Action::make('probarTekra')->label('Probar Tekra')->color('gray')->icon('heroicon-o-beaker')->visible(fn () => TekraDemo::permitido())->requiresConfirmation()->modalHeading('Comprobar conexión con Tekra')->modalDescription('Se enviará una factura ficticia por Q500 al servicio de simulación de Tekra.')->modalSubmitActionLabel('Enviar prueba')->action(fn () => app(TekraDemo::class)->probar()), Action::make('pos')->label('Abrir POS')->icon('heroicon-o-shopping-cart')->visible(fn () => static::canCreate())->url(fn () => PuntoVenta::getUrl()), CreateAction::make()->color('gray')->visible(fn () => static::canCreate())->createAnother(false)->label('Venta por lista')->using(function ($data) {
            abort_unless(static::canCreate() && (empty($data['abono']) || auth()->user()->permite('ventas.cobrar')), 403);

            return Libro::vender($data);
        })])->actions([Action::make('abonar')->visible(fn ($record) => auth()->user()->permite('ventas.cobrar') && $record->admiteCobros())->form([T::make('abono')->visible(fn () => auth()->user()->permite('ventas.cobrar'))->label('Abono (Q)')->numeric()->step(.01)->minValue(0)->maxValue(9999999)->default(0)->required(), S::make('cuenta_id')->visible(fn () => auth()->user()->permite('ventas.cobrar'))->label('Destino')->options(fn () => Cuenta::where('codigo', '100')->orWhere('tipo', 'Banco')->pluck('nombre', 'id'))->default(fn () => Cuenta::where('codigo', '100')->value('id'))->required(), T::make('referencia')->visible(fn () => auth()->user()->permite('ventas.cobrar'))->maxLength(120)])->action(fn ($record, $data) => Libro::cobrar($record->id, $data)), Action::make('ticket')->url(fn ($record) => url("admin/comprobante/$record->id"))->openUrlInNewTab(), Action::make('FEL')->label('FEL')->icon('heroicon-o-document-check')
            ->visible(fn ($record) => CertificarVenta::disponible($record))
            ->requiresConfirmation()->modalHeading(fn ($record) => 'Certificar venta #'.$record->id)
            ->modalDescription(function ($record) {
                $r = $record->receptor;

                return 'Receptor: '.($r['nombre'] ?? 'Sin nombre').' · NIT: '.($r['nit'] ?? 'Sin NIT').' · Dirección: '.($r['direccion'] ?? 'Sin dirección').' · Total Q '.number_format($record->total / 100, 2).'. '.(EntornoFel::real() ? 'Se emitirá la factura con las credenciales reales de Tekra.' : 'Tekra recibirá estos datos por HTTP sin cifrar. Usa únicamente datos ficticios.');
            })
            ->modalSubmitActionLabel('Confirmar y enviar a Tekra')
            ->action(fn ($record) => app(CertificarVenta::class)->certificar($record)),
            Action::make('factura')->label('Factura PDF')->icon('heroicon-o-document-text')->visible(fn ($record) => filled($record->uuid) && filled($record->xml))->url(fn ($record) => url("factura/$record->id"))->openUrlInNewTab(),
            Action::make('pdfFel')->label('PDF Tekra')->icon('heroicon-o-document')->visible(fn ($record) => $record->uuid && $record->fel_pdf)->url(fn ($record) => url("pdf/$record->id?ver=1"))->openUrlInNewTab(),
            Action::make('xmlFel')->label('XML')->icon('heroicon-o-arrow-down-tray')->visible(fn ($record) => filled($record->uuid))->url(fn ($record) => url("xml/$record->id")),
            Action::make('anular')->label('Anular')->color('danger')->icon('heroicon-o-x-circle')
                ->visible(fn ($record) => AnularVenta::disponible($record))
                ->requiresConfirmation()->modalHeading(fn ($record) => 'Anular factura de la venta #'.$record->id)
                ->modalDescription(fn ($record) => 'UUID '.$record->uuid.' · Total Q '.number_format($record->total / 100, 2).' · Cobros a revertir Q '.number_format(($record->total - $record->saldo) / 100, 2).'. Al confirmar Tekra, se devolverán las existencias y se revertirán las partidas. La devolución al cliente se realiza por separado. '.(EntornoFel::real() ? 'Esta acción anulará la factura en Tekra.' : 'Envío a Tekra por HTTP sin cifrar.'))
                ->form([Textarea::make('motivo')->label('Motivo de anulación')->required()->maxLength(255)->rows(3)->helperText('No incluyas información personal en el motivo.')])
                ->modalSubmitActionLabel('Solicitar anulación a Tekra')
                ->action(fn ($record, $data) => app(AnularVenta::class)->solicitar($record, $data['motivo'])),
            Action::make('completarReversion')->label('Completar reversión')->color('warning')->visible(fn ($record) => auth()->user()->permite('ventas.anular') && $record->estado === Venta::CONFIRMADA)->requiresConfirmation()->modalDescription('Aplica solo la reversión local ya confirmada por Tekra.')->action(fn ($record) => app(AnularVenta::class)->finalizar($record->id)),
            Action::make('pdfAnulacion')->label('PDF anulación')->icon('heroicon-o-document-minus')->visible(fn ($record) => in_array($record->estado, [Venta::ANULADA, Venta::CONFIRMADA]))->url(fn ($record) => url("anulacion/$record->id/pdf"))->openUrlInNewTab(),
            Action::make('acuse')->label('XML anulación')->visible(fn ($record) => in_array($record->estado, [Venta::ANULADA, Venta::CONFIRMADA]))->url(fn ($record) => url("anulacion/$record->id/xml")),
            ViewAction::make()]);
    }

    public static function getRelations(): array
    {
        return [DetalleManager::class, PagoManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListaVenta::route('/'), 'view' => VerVenta::route('/{record}')];
    }
}
