<?php

namespace App\Http\Controllers;

use App\Reporte;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class ReportePdfController
{
    public function __invoke(Reporte $reporte): Response
    {
        abort_unless(auth()->user()->permite('reportes.ver'), 403);

        $datos = $reporte();
        $pdf = new Mpdf([
            'format' => count($datos['heads']) > 5 ? 'A4-L' : 'A4',
            'tempDir' => storage_path('framework/cache/mpdf'),
            'default_font' => 'dejavusans',
            'margin_bottom' => 20,
        ]);
        $pdf->SetTitle($datos['tipo']);
        $pdf->SetHTMLFooter('<div style="text-align:right;color:#526777;font-size:9pt">Página {PAGENO} de {nbpg}</div>');

        // Limitar cada tabla para evitar el límite de PCRE en libros extensos.
        $filas = $datos['rows'];
        unset($datos['rows']);
        do {
            $rows = array_splice($filas, 0, 150);
            $pdf->WriteHTML(view('reporte-pdf', $datos + compact('rows'))->render());
            if ($filas) {
                $pdf->AddPage();
            }
        } while ($filas);

        $nombre = Str::slug($datos['tipo']).'-'.$datos['hasta'].'.pdf';

        return response($pdf->Output('', Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$nombre.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
