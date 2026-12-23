<?php

return [
    'ambiente' => env('TEKRA_FEL_AMBIENTE', 'local'),
    'url' => env('TEKRA_FEL_URL'),
    'wsdl' => env('TEKRA_FEL_WSDL'),
    'usuario' => env('TEKRA_DEMO_USUARIO'),
    'clave' => env('TEKRA_DEMO_CLAVE'),
    'cliente' => env('TEKRA_DEMO_CLIENTE'),
    'contrato' => env('TEKRA_DEMO_CONTRATO'),
    'ip' => env('TEKRA_DEMO_IP', '127.0.0.1'),
];
