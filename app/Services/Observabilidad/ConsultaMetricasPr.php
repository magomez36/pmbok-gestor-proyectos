<?php

namespace App\Services\Observabilidad;

use Carbon\CarbonImmutable;

/**
 * Métricas de la prueba de carga de un PR (spec 011, contracts/comandos.md; research D-01 y D-14).
 *
 * Las consultas se hacen 10 s después del final de la prueba, sobre una ventana que la cubre entera
 * con un margen de 10 s para el último scrape.
 */
final class ConsultaMetricasPr
{
    private const MARGEN = 10;

    private const BYTES_POR_MB = 1048576;

    public function __construct(private readonly ConsultaPrometheus $prometheus) {}

    public function consultar(string $prometheus, int $desde, int $hasta): MetricasPr
    {
        $segundos = $hasta - $desde + self::MARGEN;
        $momento = $hasta + self::MARGEN;
        $ventana = "[{$segundos}s]";
        $total = "sum(increase(pmbok_http_peticiones_total{$ventana}))";
        $umbrales = (array) config('observabilidad.umbrales_pr');

        $consultas = [
            'peticiones' => $total,
            'latencia_p95_ms' => "histogram_quantile(0.95, sum by (le) (increase(pmbok_http_duracion_segundos_bucket{$ventana})))",
            'tasa_errores_pct' => "(sum(increase(pmbok_http_peticiones_total{clase=\"5xx\"}{$ventana})) or vector(0)) / {$total}",
            'peticiones_por_segundo' => "{$total} / {$segundos}",
            'memoria_max_mb' => "max(max_over_time(pmbok_memoria_residente_bytes{$ventana}))",
        ];
        $escalas = ['peticiones' => 1, 'latencia_p95_ms' => 1000, 'tasa_errores_pct' => 100, 'peticiones_por_segundo' => 1, 'memoria_max_mb' => 1 / self::BYTES_POR_MB];

        $valores = [];
        $respondio = true;
        foreach ($consultas as $clave => $consulta) {
            try {
                $valor = $this->prometheus->valor($prometheus, $consulta, $momento);
            } catch (PrometheusNoResponde) {
                $respondio = false;
                $valores = [];
                break;
            }
            $valores[$clave] = $valor === null ? null : $valor * $escalas[$clave];
        }

        $metricas = [];
        foreach (array_keys(MetricasPr::NOMBRES) as $clave) {
            $umbral = $umbrales[$clave] ?? null;
            $metricas[$clave] = MetricaPr::evaluar($valores[$clave] ?? null, is_numeric($umbral) ? (float) $umbral : null);
        }

        $peticiones = ! $respondio ? null : (int) round($valores['peticiones'] ?? 0);

        return MetricasPr::evaluar(
            CarbonImmutable::createFromTimestampUTC($desde),
            CarbonImmutable::createFromTimestampUTC($momento),
            $peticiones,
            $metricas,
            $respondio,
        );
    }
}
