<?php

use App\Services\Calidad\LectorMonitoreo;
use App\Services\Observabilidad\EstadoMetricasPr;
use App\Services\Observabilidad\ResultadoMetrica;

// Spec 011: lectura del JSON de monitoreo para el comentario del PR (data-model.md §2).

function jsonMonitoreo(array $cambios = []): string
{
    $archivo = tempnam(sys_get_temp_dir(), 'monitoreo');
    file_put_contents($archivo, json_encode(array_replace_recursive([
        'version' => 1,
        'estado' => 'fuera_de_umbral',
        'motivo' => 'La latencia p95 supera el umbral',
        'ventana' => ['desde' => '2026-12-07T15:00:00Z', 'hasta' => '2026-12-07T15:01:10Z', 'segundos' => 70],
        'peticiones' => 812,
        'metricas' => [
            'latencia_p95_ms' => ['valor' => 1184.2, 'umbral' => 1000, 'comparacion' => '<=', 'resultado' => 'fuera'],
            'tasa_errores_pct' => ['valor' => 0.0, 'umbral' => 1, 'comparacion' => '<=', 'resultado' => 'dentro'],
            'peticiones_por_segundo' => ['valor' => 11.6, 'umbral' => null, 'comparacion' => null, 'resultado' => 'informativa'],
            'memoria_max_mb' => ['valor' => null, 'umbral' => 512, 'comparacion' => '<=', 'resultado' => 'no_disponible'],
        ],
    ], $cambios)));

    return $archivo;
}

it('lee el JSON de monitoreo', function () {
    $metricas = (new LectorMonitoreo)->leer(jsonMonitoreo());

    expect($metricas)->not->toBeNull()
        ->and($metricas->estado)->toBe(EstadoMetricasPr::FueraDeUmbral)
        ->and($metricas->motivo)->toBe('La latencia p95 supera el umbral')
        ->and($metricas->peticiones)->toBe(812)
        ->and($metricas->segundos)->toBe(70)
        ->and($metricas->metricas['latencia_p95_ms']->valor)->toBe(1184.2)
        ->and($metricas->metricas['latencia_p95_ms']->umbral)->toBe(1000.0)
        ->and($metricas->metricas['latencia_p95_ms']->resultado)->toBe(ResultadoMetrica::Fuera)
        ->and($metricas->metricas['tasa_errores_pct']->valor)->toBe(0.0)
        ->and($metricas->metricas['peticiones_por_segundo']->umbral)->toBeNull()
        ->and($metricas->metricas['memoria_max_mb']->valor)->toBeNull();
});

it('devuelve null si el archivo no existe, no se indica o está mal formado', function (?string $archivo) {
    expect((new LectorMonitoreo)->leer($archivo))->toBeNull();
})->with([
    'sin archivo' => [null],
    'no existe' => ['/no/existe/metricas.json'],
    'mal formado' => [(function () {
        $archivo = tempnam(sys_get_temp_dir(), 'monitoreo');
        file_put_contents($archivo, '{roto');

        return $archivo;
    })()],
]);

it('devuelve null si el contenido no sigue el contrato', function (array $cambios) {
    expect((new LectorMonitoreo)->leer(jsonMonitoreo($cambios)))->toBeNull();
})->with([
    'estado desconocido' => [['estado' => 'raro']],
    'versión distinta' => [['version' => 2]],
    'resultado desconocido' => [['metricas' => ['latencia_p95_ms' => ['resultado' => 'quizá']]]],
    'sin ventana' => [['ventana' => 'nada']],
    'métrica que no es un objeto' => [['metricas' => ['memoria_max_mb' => 'nada']]],
]);
