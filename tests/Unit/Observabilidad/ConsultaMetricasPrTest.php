<?php

use App\Services\Observabilidad\ConsultaMetricasPr;
use App\Services\Observabilidad\ConsultaPrometheus;
use App\Services\Observabilidad\EstadoMetricasPr;
use App\Services\Observabilidad\MetricasPr;
use App\Services\Observabilidad\ResultadoMetrica;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

// Spec 011: métricas del PR consultadas a Prometheus (contracts/comandos.md → observabilidad:metricas-pr;
// data-model.md §2; research D-01 y D-14).

const PROMETHEUS = 'http://prometheus:9090';
const DESDE = 1796606400;
const HASTA = 1796606460;

function fixturePrometheus(string $nombre, ?string $valor = null): string
{
    $contenido = (string) file_get_contents(base_path("tests/Fixtures/Observabilidad/prometheus-{$nombre}.json"));

    return $valor === null ? $contenido : str_replace('VALOR', $valor, $contenido);
}

/** Qué métrica pide una consulta PromQL del contrato. */
function metricaDeConsulta(string $consulta): string
{
    return match (true) {
        str_starts_with($consulta, 'histogram_quantile') => 'p95',
        str_contains($consulta, 'clase="5xx"') => 'errores',
        str_starts_with($consulta, 'max(') => 'memoria',
        str_contains($consulta, ') / ') => 'rps',
        default => 'peticiones',
    };
}

/**
 * Simula Prometheus. Cada valor es un número (texto), 'vacio', 'nan', 'error' o 'http500'.
 *
 * @param  array<string, string>  $cambios
 */
function prometheusSimulado(array $cambios = []): void
{
    $valores = array_merge([
        'peticiones' => '812',
        'p95' => '0.18421',
        'errores' => '0',
        'rps' => '11.6',
        'memoria' => '150470656',
    ], $cambios);

    Http::fake(function (Request $peticion) use ($valores) {
        $valor = $valores[metricaDeConsulta((string) $peticion['query'])];

        return match ($valor) {
            'vacio' => Http::response(fixturePrometheus('vacio')),
            'nan' => Http::response(fixturePrometheus('nan')),
            'error' => Http::response(fixturePrometheus('error'), 400),
            'http500' => Http::response('', 500),
            default => Http::response(fixturePrometheus('vector', $valor)),
        };
    });
}

function consultarPr(): MetricasPr
{
    return app(ConsultaMetricasPr::class)->consultar(PROMETHEUS, DESDE, HASTA);
}

it('lanza las cinco consultas del contrato con la ventana y el momento correctos', function () {
    prometheusSimulado();

    consultarPr();

    $esperadas = [
        'sum(increase(pmbok_http_peticiones_total[70s]))',
        'histogram_quantile(0.95, sum by (le) (increase(pmbok_http_duracion_segundos_bucket[70s])))',
        '(sum(increase(pmbok_http_peticiones_total{clase="5xx"}[70s])) or vector(0)) / sum(increase(pmbok_http_peticiones_total[70s]))',
        'sum(increase(pmbok_http_peticiones_total[70s])) / 70',
        'max(max_over_time(pmbok_memoria_residente_bytes[70s]))',
    ];

    foreach ($esperadas as $consulta) {
        Http::assertSent(fn (Request $peticion) => str_starts_with($peticion->url(), PROMETHEUS.'/api/v1/query?')
            && $peticion['query'] === $consulta
            && (int) $peticion['time'] === HASTA + 10);
    }
    Http::assertSentCount(5);
});

it('convierte las unidades, redondea a 1 decimal y queda correcto dentro de los umbrales', function () {
    prometheusSimulado();

    $metricas = consultarPr();

    expect($metricas->estado)->toBe(EstadoMetricasPr::Correcto)
        ->and($metricas->motivo)->toBeNull()
        ->and($metricas->peticiones)->toBe(812)
        ->and($metricas->segundos)->toBe(70)
        ->and($metricas->toArray())->toBe([
            'version' => 1,
            'estado' => 'correcto',
            'motivo' => null,
            'ventana' => ['desde' => '2026-12-07T01:20:00Z', 'hasta' => '2026-12-07T01:21:10Z', 'segundos' => 70],
            'peticiones' => 812,
            'metricas' => [
                'latencia_p95_ms' => ['valor' => 184.2, 'umbral' => 1000, 'comparacion' => '<=', 'resultado' => 'dentro'],
                'tasa_errores_pct' => ['valor' => 0.0, 'umbral' => 1, 'comparacion' => '<=', 'resultado' => 'dentro'],
                'peticiones_por_segundo' => ['valor' => 11.6, 'umbral' => null, 'comparacion' => null, 'resultado' => 'informativa'],
                'memoria_max_mb' => ['valor' => 143.5, 'umbral' => 512, 'comparacion' => '<=', 'resultado' => 'dentro'],
            ],
        ]);
});

it('convierte la tasa de errores a porcentaje', function () {
    prometheusSimulado(['errores' => '0.00369']);

    expect(consultarPr()->metricas['tasa_errores_pct']->valor)->toBe(0.4);
});

it('marca fuera de umbral cada métrica que lo supera, con el motivo', function (string $metrica, string $valor, string $clave, string $motivo) {
    prometheusSimulado([$metrica => $valor]);

    $metricas = consultarPr();

    expect($metricas->estado)->toBe(EstadoMetricasPr::FueraDeUmbral)
        ->and($metricas->metricas[$clave]->resultado)->toBe(ResultadoMetrica::Fuera)
        ->and($metricas->motivo)->toBe($motivo);
})->with([
    'latencia' => ['p95', '1.2', 'latencia_p95_ms', 'La latencia p95 supera el umbral'],
    'errores' => ['errores', '0.05', 'tasa_errores_pct', 'La tasa de errores supera el umbral'],
    'memoria' => ['memoria', (string) (600 * 1048576), 'memoria_max_mb', 'La memoria máxima supera el umbral'],
]);

it('considera dentro un valor exactamente igual al umbral', function () {
    prometheusSimulado(['p95' => '1']);

    expect(consultarPr()->metricas['latencia_p95_ms']->resultado)->toBe(ResultadoMetrica::Dentro);
});

it('une los motivos cuando varias métricas superan su umbral', function () {
    prometheusSimulado(['p95' => '2', 'errores' => '0.5']);

    expect(consultarPr()->motivo)->toBe('La latencia p95 supera el umbral; La tasa de errores supera el umbral');
});

it('las peticiones por segundo nunca bloquean', function () {
    prometheusSimulado(['rps' => '100000']);

    $metricas = consultarPr();

    expect($metricas->estado)->toBe(EstadoMetricasPr::Correcto)
        ->and($metricas->metricas['peticiones_por_segundo']->resultado)->toBe(ResultadoMetrica::Informativa);
});

it('deja sin datos una métrica vacía, NaN o con error', function (string $respuesta) {
    prometheusSimulado(['p95' => $respuesta]);

    $metricas = consultarPr();

    expect($metricas->estado)->toBe(EstadoMetricasPr::SinDatos)
        ->and($metricas->metricas['latencia_p95_ms']->valor)->toBeNull()
        ->and($metricas->metricas['latencia_p95_ms']->resultado)->toBe(ResultadoMetrica::NoDisponible)
        ->and($metricas->motivo)->toBe('Prometheus no devolvió datos de la latencia p95');
})->with(['vacio', 'nan', 'error', 'http500']);

it('enumera todas las métricas sin datos', function () {
    prometheusSimulado(['p95' => 'vacio', 'memoria' => 'nan']);

    expect(consultarPr()->motivo)->toBe('Prometheus no devolvió datos de la latencia p95, la memoria máxima');
});

it('queda sin datos si la prueba de carga no generó peticiones', function (string $peticiones) {
    prometheusSimulado(['peticiones' => $peticiones, 'errores' => 'nan', 'p95' => 'nan']);

    $metricas = consultarPr();

    expect($metricas->estado)->toBe(EstadoMetricasPr::SinDatos)
        ->and($metricas->peticiones)->toBe(0)
        ->and($metricas->motivo)->toBe('La prueba de carga no generó peticiones');
})->with(['0', 'vacio']);

it('queda sin datos si Prometheus no responde', function () {
    Http::fake(fn () => throw new ConnectionException('cURL error 7: Failed to connect'));

    $metricas = consultarPr();

    expect($metricas->estado)->toBe(EstadoMetricasPr::SinDatos)
        ->and($metricas->motivo)->toBe('Prometheus no respondió')
        ->and($metricas->peticiones)->toBeNull()
        ->and(collect($metricas->metricas)->every(fn ($m) => $m->resultado === ResultadoMetrica::NoDisponible))->toBeTrue();
});

it('fija un tiempo máximo de 10 s en cada consulta', function () {
    expect(ConsultaPrometheus::TIEMPO_MAXIMO)->toBe(10);
});
