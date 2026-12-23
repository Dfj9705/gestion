<style>
body{font-family:dejavusans;color:#183936;font-size:9.5pt}
table{border-collapse:collapse;width:100%;font-size:9.5pt}
td,th{vertical-align:top;padding:0;line-height:1.45;word-wrap:break-word}
.right{text-align:right}
.muted{color:#486562;font-size:8.5pt}
.label{font-size:8pt;font-weight:bold;color:#087765;letter-spacing:1px}
.block{background:#edf6f3;padding:14px 15px}
.items th{background:#10524b;color:white;padding:10px 8px;font-size:8.5pt}
.items td{border-bottom:1px solid #dce8e4;padding:11px 8px}
.total{background:#086e60;color:white;padding:11px;font-size:13pt;font-weight:bold}
</style>
<table><tr><td style="background:#087968;height:5px;width:86%"></td><td style="background:#e6af4b;height:5px"></td></tr></table>
<table style="margin-top:22px"><tr>
<td style="width:55%"><span class="label">DOCUMENTO TRIBUTARIO ELECTRÓNICO</span><br>
<span style="font-size:26pt;font-weight:bold">Factura</span><br>
<span class="muted">Venta #<?php echo e($venta->id); ?> &nbsp; · &nbsp; <?php echo e((string)$general->attributes()['CodigoMoneda']); ?></span></td>
<td class="right" style="width:45%"><span class="label">SERIE Y NÚMERO</span><br>
<b style="font-size:12pt"><?php echo e((string)$auth->attributes()['Serie']); ?> &nbsp; <?php echo e((string)$auth->attributes()['Numero']); ?></b><br>
<span class="muted">Emisión &nbsp; <?php echo e($fecha($general->attributes()['FechaHoraEmision'])); ?></span><br>
<span style="color:#97580a;font-size:9pt;font-weight:bold"><?php echo e($venta->fel_origen==='produccion'?'':'MUESTRA'); ?></span></td>
</tr></table>
<table style="margin-top:20px"><tr>
<td class="block" style="width:50%;border-right:4px solid white"><span class="label">EMISOR</span><br>
<b><?php echo e((string)$emisor->attributes()['NombreEmisor']); ?></b><br>
NIT <?php echo e((string)$emisor->attributes()['NITEmisor']); ?><br>
<span class="muted"><?php echo e((string)$emisor->attributes()['NombreComercial']); ?> · Est. <?php echo e((string)$emisor->attributes()['CodigoEstablecimiento']); ?><br>
<?php echo e((string)$emisor->DireccionEmisor->Direccion); ?><br><?php echo e((string)$emisor->DireccionEmisor->Municipio); ?>, <?php echo e((string)$emisor->DireccionEmisor->Departamento); ?></span></td>
<td class="block" style="width:50%;border-left:4px solid white"><span class="label">RECEPTOR</span><br>
<b><?php echo e((string)$receptor->attributes()['NombreReceptor']); ?></b><br>
NIT <?php echo e((string)$receptor->attributes()['IDReceptor']); ?><br>
<span class="muted"><?php echo e((string)$receptor->DireccionReceptor->Direccion); ?></span></td>
</tr></table>
<table class="items" style="margin-top:24px">
<thead><tr><th style="width:9%">Cant.</th><th style="width:49%;text-align:left">Descripción</th><th class="right" style="width:21%">P. unitario (Q)</th><th class="right" style="width:21%">Importe (Q)</th></tr></thead>
<tbody>
<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $datos->Items->Item; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
<tr><td style="text-align:center"><?php echo e((float)(string)$item->Cantidad); ?></td><td><?php echo e((string)$item->Descripcion); ?></td><td class="right"><?php echo e($monto($item->PrecioUnitario)); ?></td><td class="right"><?php echo e($monto($item->Total)); ?></td></tr>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</tbody></table>
<table style="margin-top:16px;page-break-inside:avoid">
<tr><td style="width:50%"></td><td style="padding:10px;width:22%">IVA incluido</td><td class="right" style="padding:10px;width:28%">Q <?php echo e($monto($datos->Totales->TotalImpuestos->TotalImpuesto->attributes()['TotalMontoImpuesto'])); ?></td></tr>
<tr><td></td><td class="total">Total</td><td class="total right">Q <?php echo e($monto($datos->Totales->GranTotal)); ?></td></tr>
</table>
<table style="margin-top:36px;page-break-inside:avoid;border-top:1px solid #cfdedb">
<tr><td rowspan="2" style="width:23%;padding:12px 10px 0 0;text-align:center"><img src="var:qr" style="width:34mm"><br><span class="muted"><?php echo e($venta->fel_qr ? 'QR Tekra' : 'UUID'); ?></span></td><td colspan="2" style="padding-top:16px"><span class="label">NÚMERO DE AUTORIZACIÓN</span><br><b style="font-size:10.5pt"><?php echo e((string)$auth); ?></b></td></tr>
<tr><td style="padding-top:15px;width:42%"><span class="muted">Certificador</span><br><?php echo e((string)$cert->NombreCertificador); ?><br>NIT <?php echo e((string)$cert->NITCertificador); ?></td>
<td style="padding-top:15px"><span class="muted">Fecha de certificación</span><br><?php echo e($fecha($cert->FechaHoraCertificacion)); ?></td></tr>
</table>
<?php /**PATH C:\laragon\www\gestion\resources\views/factura-pdf.blade.php ENDPATH**/ ?>