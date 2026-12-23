<dte:GTDocumento Version="0.1" xmlns:dte="http://www.sat.gob.gt/dte/fel/0.2.0" xmlns:cfc="http://www.sat.gob.gt/dte/fel/CompCambiaria/0.1.0" xmlns:cex="http://www.sat.gob.gt/face2/ComplementoExportaciones/0.1.0" xmlns:cfe="http://www.sat.gob.gt/face2/ComplementoFacturaEspecial/0.1.0" xmlns:cno="http://www.sat.gob.gt/face2/ComplementoReferenciaNota/0.1.0" xmlns:ds="http://www.w3.org/2000/09/xmldsig#" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
    <dte:SAT ClaseDocumento="dte">
        <dte:DTE ID="DatosCertificados">
            <dte:DatosEmision ID="DatosEmision">
                <dte:DatosGenerales Tipo="FACT" FechaHoraEmision="{{ $v->created_at->toIso8601String() }}" CodigoMoneda="GTQ" />
                <dte:Emisor NITEmisor="{{ $e['nit'] }}" NombreEmisor="{{ $e['nombre'] }}" CodigoEstablecimiento="{{ $e['establecimiento'] }}" NombreComercial="{{ $e['comercial'] }}" AfiliacionIVA="GEN">
                    <dte:DireccionEmisor>
                        <dte:Direccion>{{ $e['direccion'] }}</dte:Direccion>
                        <dte:CodigoPostal>{{ $e['postal'] }}</dte:CodigoPostal>
                        <dte:Municipio>{{ $e['municipio'] }}</dte:Municipio>
                        <dte:Departamento>{{ $e['departamento'] }}</dte:Departamento>
                        <dte:Pais>GT</dte:Pais>
                    </dte:DireccionEmisor>
                </dte:Emisor>
                <dte:Receptor IDReceptor="{{ $v->receptor['nit'] }}" NombreReceptor="{{ $v->receptor['nombre'] }}">
                    <dte:DireccionReceptor>
                        <dte:Direccion>{{ $v->receptor['direccion'] }}</dte:Direccion>
                        <dte:CodigoPostal>0</dte:CodigoPostal>
                        <dte:Municipio></dte:Municipio>
                        <dte:Departamento></dte:Departamento>
                        <dte:Pais>GT</dte:Pais>
                    </dte:DireccionReceptor>
                </dte:Receptor>
                <dte:Frases>
                    <dte:Frase TipoFrase="{{ $e['tipo_frase'] ?? '1' }}" CodigoEscenario="{{ $e['escenario'] ?? '1' }}" />
                </dte:Frases>
                <dte:Items>
@php($tax=0)
@foreach($v->detalles as $d)
@php($iva=(int)round($d->importe*10000*12/112))
@php($tax+=$iva)
<dte:Item NumeroLinea="{{ $loop->iteration }}" BienOServicio="B">
<dte:Cantidad>{{ $d->cantidad }}</dte:Cantidad>
<dte:Descripcion>{{ $d->descripcion }}</dte:Descripcion>
<dte:PrecioUnitario>{{ $fmt($d->precio*10000) }}</dte:PrecioUnitario>
<dte:Precio>{{ $fmt($d->importe*10000) }}</dte:Precio>
<dte:Descuento>0.00</dte:Descuento>
<dte:Impuestos><dte:Impuesto>
<dte:NombreCorto>IVA</dte:NombreCorto>
<dte:CodigoUnidadGravable>1</dte:CodigoUnidadGravable>
<dte:MontoGravable>{{ $fmt($d->importe*10000-$iva) }}</dte:MontoGravable>
<dte:MontoImpuesto>{{ $fmt($iva) }}</dte:MontoImpuesto>
</dte:Impuesto></dte:Impuestos>
<dte:Total>{{ $fmt($d->importe*10000) }}</dte:Total>
</dte:Item>
@endforeach
</dte:Items>
                <dte:Totales>
                    <dte:TotalImpuestos>
                        <dte:TotalImpuesto NombreCorto="IVA" TotalMontoImpuesto="{{ $fmt($tax) }}" />
                    </dte:TotalImpuestos>
                    <dte:GranTotal>{{ $fmt($v->total*10000) }}</dte:GranTotal>
                </dte:Totales>
            </dte:DatosEmision>
        </dte:DTE>
	<dte:Adenda>
           <DECertificador>{{ $e['prefijo'] }}-{{ $v->id }}</DECertificador>
       </dte:Adenda>
    </dte:SAT>
</dte:GTDocumento>
