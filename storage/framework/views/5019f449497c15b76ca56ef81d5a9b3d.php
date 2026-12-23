<style>
body{font-family:dejavusans;color:#193937;font-size:10pt}
table{width:100%;border-collapse:collapse;font-size:10pt}
td{padding:10px 0;vertical-align:top;line-height:1.5;word-wrap:break-word}
.label{font-size:8pt;font-weight:bold;color:#087765;letter-spacing:1px}
.muted{font-size:9pt;color:#526d69}
.pale{background:#eff6f4;padding:14px}
</style>
<?php ($d=$acuse->DatosGenerales->attributes()); ?>
<table style="border-top:5px solid #087968">
<tr><td style="padding-top:20px;width:70%"><span class="label">FACTURA ELECTRÓNICA</span><br>
<b style="font-size:21pt">Constancia de anulación</b><br>
<span class="muted">Venta #<?php echo e($venta->id); ?> · <?php echo e($fecha($d['FechaHoraAnulacion'])); ?></span></td>
<td style="text-align:right;padding-top:25px"><b style="color:#ae392f;font-size:13pt">ANULADA</b><br>
<span class="muted"><?php echo e($venta->fel_origen==='produccion'?'':'MUESTRA'); ?></span></td></tr>
</table>
<table style="margin-top:15px">
<tr><td class="pale" style="width:50%;border-right:4px solid white"><span class="label">EMISOR</span><br><b><?php echo e((string)$emisor->attributes()['NombreEmisor']); ?></b><br>NIT <?php echo e((string)$d['NITEmisor']); ?></td>
<td class="pale" style="border-left:4px solid white"><span class="label">RECEPTOR</span><br><b><?php echo e((string)$receptor->attributes()['NombreReceptor']); ?></b><br>NIT <?php echo e((string)$d['IDReceptor']); ?></td></tr>
</table>
<table style="margin-top:14px">
<tr><td colspan="2"><span class="label">AUTORIZACIÓN DE LA FACTURA ORIGINAL</span><br><b><?php echo e($venta->uuid); ?></b></td></tr>
<tr><td style="width:50%"><span class="muted">Serie y número</span><br><?php echo e((string)$auth->attributes()['Serie']); ?> · <?php echo e((string)$auth->attributes()['Numero']); ?></td>
<td><span class="muted">Fecha de emisión</span><br><?php echo e($fecha($d['FechaEmisionDocumentoAnular'])); ?></td></tr>
<tr><td colspan="2" class="pale"><span class="label">MOTIVO DE ANULACIÓN</span><br><?php echo e((string)$d['MotivoAnulacion']); ?></td></tr>
<tr><td style="background:#11554c;color:white;padding:12px">Importe anulado</td>
<td style="text-align:right;background:#11554c;color:white;padding:12px;font-size:12pt"><b>Q <?php echo e($monto($datos->Totales->GranTotal)); ?></b></td></tr>
</table>
<table style="margin-top:22px;page-break-inside:avoid;border-top:1px solid #cededb">
<tr><td><span class="label">CERTIFICACIÓN DE ANULACIÓN</span><br>
<?php echo e((string)$acuse->Certificacion->NombreCertificador); ?><br>NIT <?php echo e((string)$acuse->Certificacion->NITCertificador); ?><br>
<?php echo e($fecha($acuse->Certificacion->FechaHoraCertificacion)); ?></td>
<td style="text-align:center;width:25%"><img src="var:qr" style="width:32mm"><br><span class="muted">Factura original</span></td></tr></table>
<?php /**PATH C:\laragon\www\gestion\resources\views/anulacion-pdf.blade.php ENDPATH**/ ?>