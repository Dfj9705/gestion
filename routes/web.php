<?php

use App\FacturaPdf;
use App\Http\Controllers\ReportePdfController;
use App\Models\Partida;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('welcome');
});
Route::middleware('auth')->group(function () {
    Route::get('/bancos/soporte/{partida}', function (Partida $partida) {
        abort_unless(auth()->user()->permite('cuentas.ver'), 403);
        $archivo = $partida->operacionBancaria?->archivo;
        $disk = Storage::disk('local');
        abort_unless($archivo && $disk->exists($archivo), 404);

        return $disk->download($archivo, 'Comprobante-'.$partida->id.'.'.pathinfo($archivo, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    })->name('bancos.soporte');

    Route::get('/reportes/pdf', ReportePdfController::class)->name('reportes.pdf');

    Route::get('/reportes', function () {
        abort_unless(auth()->user()->permite('reportes.ver'), 403);

        return redirect('/admin/reportes?'.http_build_query(request()->query()));
    });
    Route::get('/ticket/{venta}', function (Venta $venta) {
        abort_unless(auth()->user()->permite('ventas.ver'), 403);

        return redirect('/admin/comprobante/'.$venta->id);
    });
    Route::get('/factura/{venta}', function (Venta $venta) {
        abort_unless(auth()->user()->permite('ventas.ver'), 403);
        abort_unless($venta->uuid && $venta->xml, 404);
        $pdf = app(FacturaPdf::class)->generar($venta);
        $modo = request()->boolean('descargar') ? 'attachment' : 'inline';

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Disposition' => $modo.'; filename="Factura-'.$venta->uuid.'.pdf"']);
    });
    Route::get('/factura/{venta}/termica', function (Venta $venta) {
        abort_unless(auth()->user()->permite('ventas.ver'), 403);
        abort_unless($venta->uuid && $venta->xml, 404);

        return response(app(FacturaPdf::class)->generar($venta, termica: true), 200, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'inline; filename="Factura-80mm-'.$venta->uuid.'.pdf"',
        ]);
    });
    Route::get('/pdf/{venta}', function (Venta $venta) {
        abort_unless(auth()->user()->permite('ventas.ver'), 403);
        abort_unless($venta->uuid && $venta->fel_pdf, 404);
        $pdf = base64_decode(DB::table('fel_archivos')->where('venta_id', $venta->id)->value('pdf_base64') ?? '', true);
        abort_unless($pdf !== false && str_starts_with($pdf, '%PDF-'), 404);

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Disposition' => (request()->boolean('ver') ? 'inline' : 'attachment').'; filename="Tekra-'.$venta->uuid.'.pdf"']);
    });
    Route::get('/anulacion/{venta}/{tipo}', function (Venta $venta, string $tipo) {
        abort_unless(auth()->user()->permite('ventas.ver'), 403);
        abort_unless($venta->uuid && $venta->anulacion?->confirmada_at && $venta->anulacion->respuesta, 404);
        if ($tipo === 'original') {
            $pdf = base64_decode($venta->anulacion->pdf_tekra ?? '', true);
            abort_unless($pdf && str_starts_with($pdf, '%PDF-'), 404);
        } else {
            $pdf = app(FacturaPdf::class)->generar($venta, true);
        }
        $modo = request()->boolean('descargar') ? 'attachment' : 'inline';

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Disposition' => $modo.'; filename="Anulacion-'.$tipo.'-'.$venta->uuid.'.pdf"']);
    })->whereIn('tipo', ['pdf', 'original']);
    Route::get('/anulacion/{venta}/xml', function (Venta $venta) {
        abort_unless(auth()->user()->permite('ventas.ver'), 403);
        abort_unless($venta->anulacion?->respuesta && $venta->anulacion->confirmada_at, 404);

        return response($venta->anulacion->respuesta, 200, ['Content-Type' => 'application/xml', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Disposition' => 'attachment; filename="Anulacion-'.$venta->uuid.'.xml"']);
    });
    Route::get('/xml/{venta}', function (Venta $venta) {
        abort_unless(auth()->user()->permite('ventas.ver'), 403);
        abort_unless($venta->xml, 404);

        $nombre = $venta->uuid ? 'FEL-'.$venta->uuid : 'venta-'.$venta->id;

        return response($venta->xml, 200, ['Content-Type' => 'application/xml', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Disposition' => 'attachment; filename="'.$nombre.'.xml"']);
    });
});
Route::redirect('/login', '/admin/login')->name('login');
