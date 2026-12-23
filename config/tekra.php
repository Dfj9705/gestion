<?php

return [
    'nit' => env('TEKRA_NIT'),
    'nombre' => env('TEKRA_NOMBRE'),
    'comercial' => env('TEKRA_COMERCIAL'),
    'establecimiento' => env('TEKRA_ESTABLECIMIENTO'),
    'direccion' => env('TEKRA_DIRECCION'),
    'postal' => env('TEKRA_POSTAL'),
    'municipio' => env('TEKRA_MUNICIPIO'),
    'departamento' => env('TEKRA_DEPARTAMENTO'),
    'prefijo' => env('TEKRA_PREFIJO'),
    'usuario' => env('TEKRA_USUARIO'),
    'clave' => env('TEKRA_CLAVE'),
    'cliente' => env('TEKRA_CLIENTE'),
    'contrato' => env('TEKRA_CONTRATO'),
    'ip' => env('TEKRA_IP'),
    'url' => env('TEKRA_URL'),
    'wsdl' => env('TEKRA_WSDL'),
    'habilitado' => env('TEKRA_HABILITAR_EMISION', false),
    'origen' => env('TEKRA_ID_ORIGEN', 'Gestion'),
    'tipo_frase' => env('TEKRA_TIPO_FRASE'),
    'escenario' => env('TEKRA_ESCENARIO'),
];
