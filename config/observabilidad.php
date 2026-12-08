<?php

/*
|--------------------------------------------------------------------------
| Observabilidad (spec 011)
|--------------------------------------------------------------------------
|
| Métricas de la aplicación en formato Prometheus (GET /metrics) y umbrales
| de la prueba de carga de cada PR. Ver specs/011-observabilidad/data-model.md §3.
|
*/

return [

    'metricas' => [
        // Bearer token que exige /metrics. Sin token: abierta fuera de producción y oculta (404) en
        // producción (research D-09).
        'token' => env('METRICAS_TOKEN') ?: null,

        // auto: APCu si está activo (servidor web); si no, en memoria (consola y tests). Research D-07.
        'almacen' => env('METRICAS_ALMACEN', 'auto'),

        'prefijo_apcu' => 'pmbok',
    ],

    // Límite de memoria del entorno (512 en Render y en el entorno temporal). 0 = sin límite publicado.
    'memoria_limite_mb' => (int) env('APP_MEMORIA_LIMITE_MB', 0),

    // Umbrales que bloquean el PR (research D-01). Las peticiones por segundo son informativas.
    'umbrales_pr' => [
        'latencia_p95_ms' => 1000,
        'tasa_errores_pct' => 1,
        'memoria_max_mb' => 512,
    ],

];
