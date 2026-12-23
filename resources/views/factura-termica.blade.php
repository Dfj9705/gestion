<style>
body { color:#000; font-size:9pt; line-height:1.24 }
.center { text-align:center }
.rule { border-top:1px dashed #000; margin-top:2mm; padding-top:2mm }
table { width:100%; font-size:9pt; border-collapse:collapse }
td { padding:0.5mm 0 }
.right { text-align:right }
</style>
<div class="center">
<b style="font-size:11pt">{{ (string)$emisor->attributes()['NombreComercial'] }}</b><br>
{{ (string)$emisor->attributes()['NombreEmisor'] }}<br>
NIT {{ (string)$emisor->attributes()['NITEmisor'] }} · Est. {{ (string)$emisor->attributes()['CodigoEstablecimiento'] }}<br>
{{ (string)$emisor->DireccionEmisor->Direccion }}<br>
{{ (string)$emisor->DireccionEmisor->Municipio }}, {{ (string)$emisor->DireccionEmisor->Departamento }}
<div class="rule"><b>FACTURA ELECTRÓNICA</b><br>
@if($venta->fel_origen !== 'produccion')<b>MUESTRA</b><br>@endif
@if(in_array($venta->estado,[\App\Models\Venta::ANULADA,\App\Models\Venta::CONFIRMADA],true))<b>FACTURA ANULADA</b><br>@endif
Serie {{ (string)$auth->attributes()['Serie'] }} · N.º {{ (string)$auth->attributes()['Numero'] }}<br>
Emisión {{ $fecha($general->attributes()['FechaHoraEmision']) }}</div>
</div>
<div class="rule"><b>Cliente</b> {{ (string)$receptor->attributes()['NombreReceptor'] }}<br>
NIT {{ (string)$receptor->attributes()['IDReceptor'] }}<br>{{ (string)$receptor->DireccionReceptor->Direccion }}</div>
<div class="rule"></div>
@foreach($datos->Items->Item as $item)
<div style="page-break-inside:avoid"><b>{{ (string)$item->Descripcion }}</b>
<table><tr><td>{{ (float)(string)$item->Cantidad }} × Q {{ $monto($item->PrecioUnitario) }}</td><td class="right">Q {{ $monto($item->Total) }}</td></tr></table></div>
@endforeach
<div class="rule"></div>
<table><tr><td>IVA incluido</td><td class="right">Q {{ $monto($datos->Totales->TotalImpuestos->TotalImpuesto->attributes()['TotalMontoImpuesto']) }}</td></tr>
<tr><td><b>TOTAL GTQ</b></td><td class="right"><b>Q {{ $monto($datos->Totales->GranTotal) }}</b></td></tr></table>
<div class="center rule" style="page-break-inside:avoid;font-size:8pt"><b>Autorización</b><br>
{{ substr((string)$auth,0,19) }}<br>{{ substr((string)$auth,19) }}<br>
<img src="var:qr" style="width:29mm"><br>
{{ $venta->fel_qr ? 'QR Tekra' : 'UUID' }} · Venta #{{ $venta->id }}<br>
{{ (string)$cert->NombreCertificador }}<br>NIT {{ (string)$cert->NITCertificador }}<br>
Certificación {{ $fecha($cert->FechaHoraCertificacion) }}</div>
