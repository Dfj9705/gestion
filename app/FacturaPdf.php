<?php

namespace App;

use App\Models\Venta;
use Carbon\Carbon;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class FacturaPdf
{
    public function generar(Venta $venta, bool $anulacion = false): string
    {
        $xml = (string) $venta->xml;
        abort_if(! $venta->uuid || ! $xml || stripos($xml, '<!DOCTYPE') !== false, 422, 'Documento FEL no disponible.');
        $root = simplexml_load_string($xml, options: LIBXML_NONET);
        abort_if($root === false, 422, 'No se pudo leer el XML certificado.');
        $dte = $root->children('http://www.sat.gob.gt/dte/fel/0.2.0')->SAT->DTE;
        $datos = $dte->DatosEmision;
        $cert = $dte->Certificacion;
        $auth = $cert->NumeroAutorizacion;
        abort_unless(strcasecmp(trim((string) $auth), $venta->uuid) === 0 && is_numeric((string) $datos->Totales->GranTotal), 422, 'La autorización no coincide con la venta.');
        $emisor = $datos->Emisor;
        $receptor = $datos->Receptor;
        $general = $datos->DatosGenerales;
        $monto = fn ($v) => number_format((float) (string) $v, 2, '.', ',');
        $fecha = fn ($v) => trim((string) $v) === '' ? '—' : Carbon::parse((string) $v)->format('d/m/Y H:i:s');
        $acuse = null;
        if ($anulacion) {
            $a = $venta->anulacion;
            abort_unless($a?->confirmada_at && $a->respuesta && ! str_contains(strtoupper($a->respuesta), '<!DOCTYPE'), 404);
            $doc = simplexml_load_string($a->respuesta, options: LIBXML_NONET);
            abort_if($doc === false, 422);
            $acuse = $doc->children('http://www.sat.gob.gt/dte/fel/0.1.0')->SAT->AnulacionDTE;
            abort_unless(strcasecmp((string) $acuse->DatosGenerales->attributes()['NumeroDocumentoAAnular'], $venta->uuid) === 0, 422);
        }
        $html = view($anulacion ? 'anulacion-pdf' : 'factura-pdf', compact('acuse', 'venta', 'datos', 'cert', 'auth', 'emisor', 'receptor', 'general', 'monto', 'fecha'))->render();
        $pdf = new Mpdf(['format' => 'A4', 'tempDir' => storage_path('framework/cache/mpdf'), 'default_font' => 'dejavusans', 'margin_top' => 17, 'margin_bottom' => 25, 'margin_left' => 16, 'margin_right' => 16]);
        $pdf->imageVars['qr'] = CodigoFactura::png($venta);
        $pdf->SetTitle(($anulacion ? 'Anulación ' : 'Factura ').$venta->uuid);
        $pdf->SetAuthor((string) $emisor->attributes()['NombreEmisor']);
        $pdf->SetHTMLFooter('<table width="100%" style="border-top:1px solid #cfdedb;font-size:8pt;color:#486563"><tr><td style="padding-top:7px">GESTIÓN &nbsp; / &nbsp; '.($anulacion ? 'ANULACIÓN' : 'FACTURA').'</td><td style="padding-top:7px;text-align:right">{PAGENO} / {nbpg}</td></tr></table>');
        if (! $anulacion && in_array($venta->estado, [Venta::ANULADA, Venta::CONFIRMADA], true)) {
            $pdf->SetWatermarkText('ANULADA', 0.18);
            $pdf->showWatermarkText = true;
        }
        $pdf->WriteHTML($html);

        return $pdf->Output('', Destination::STRING_RETURN);
    }
}
