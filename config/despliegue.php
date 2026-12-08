<?php

/*
|--------------------------------------------------------------------------
| Entorno desplegado (spec 011)
|--------------------------------------------------------------------------
|
| Datos de demostración del entorno desplegado (research D-25). La contraseña es
| un secreto del alojamiento: nunca la pública del entorno local.
|
*/

return [

    'demostracion' => [
        'habilitada' => (bool) env('DEMO_HABILITADA', false),
        'contrasena' => env('DEMO_CONTRASENA') ?: null,
        'longitud_minima' => 12,
    ],

];
