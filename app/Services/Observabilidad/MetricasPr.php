<?php

namespace App\Services\Observabilidad;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Throwable;

/**
 * Métricas del entorno temporal de un PR (data-model.md §2): lo que escribe
 * `observabilidad:metricas-pr` en `build/monitoreo/metricas.json` y lee `calidad:resumen-pr`.
 */
final readonly class MetricasPr
{
    public const VERSION = 1;

    /** @var array<string, string> clave => nombre en las frases (motivo y comentario) */
    public const NOMBRES = [
        'latencia_p95_ms' => 'la latencia p95',
        'tasa_errores_pct' => 'la tasa de errores',
        'peticiones_por_segundo' => 'las peticiones por segundo',
        'memoria_max_mb' => 'la memoria máxima',
    ];

    /** Duración de la ventana consultada, en segundos. */
    public int $segundos;

    /**
     * @param  array<string, MetricaPr>  $metricas  en el orden de NOMBRES
     */
    public function __construct(
        public EstadoMetricasPr $estado,
        public ?string $motivo,
        public CarbonImmutable $desde,
        public CarbonImmutable $hasta,
        public ?int $peticiones,
        public array $metricas,
    ) {
        $this->segundos = (int) $desde->diffInSeconds($hasta);
    }

    /** @param  array<string, MetricaPr>  $metricas */
    public static function evaluar(CarbonImmutable $desde, CarbonImmutable $hasta, ?int $peticiones, array $metricas, bool $prometheusRespondio = true): self
    {
        $sinDatos = array_keys(array_filter($metricas, fn (MetricaPr $m) => $m->resultado === ResultadoMetrica::NoDisponible));
        $fuera = array_keys(array_filter($metricas, fn (MetricaPr $m) => $m->resultado === ResultadoMetrica::Fuera));

        [$estado, $motivo] = match (true) {
            ! $prometheusRespondio => [EstadoMetricasPr::SinDatos, 'Prometheus no respondió'],
            $peticiones === 0 => [EstadoMetricasPr::SinDatos, 'La prueba de carga no generó peticiones'],
            $sinDatos !== [] => [EstadoMetricasPr::SinDatos, 'Prometheus no devolvió datos de '.implode(', ', array_map(fn ($c) => self::NOMBRES[$c], $sinDatos))],
            $fuera !== [] => [EstadoMetricasPr::FueraDeUmbral, implode('; ', array_map(fn ($c) => ucfirst(self::NOMBRES[$c]).' supera el umbral', $fuera))],
            default => [EstadoMetricasPr::Correcto, null],
        };

        return new self($estado, $motivo, $desde, $hasta, $peticiones, $metricas);
    }

    /** Lee el JSON del contrato; null si no lo sigue. */
    public static function desdeArray(mixed $datos): ?self
    {
        try {
            if (! is_array($datos) || ($datos['version'] ?? null) !== self::VERSION || ! is_array($datos['ventana'] ?? null) || ! is_array($datos['metricas'] ?? null)) {
                return null;
            }

            return new self(
                EstadoMetricasPr::from((string) ($datos['estado'] ?? '')),
                is_string($datos['motivo'] ?? null) ? $datos['motivo'] : null,
                CarbonImmutable::parse((string) $datos['ventana']['desde'], 'UTC'),
                CarbonImmutable::parse((string) $datos['ventana']['hasta'], 'UTC'),
                is_int($datos['peticiones'] ?? null) ? $datos['peticiones'] : null,
                self::metricasDesdeArray($datos['metricas']),
            );
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Las cuatro métricas del JSON; lanza una excepción si falta alguna o no sigue el contrato.
     *
     * @param  array<mixed>  $datos
     * @return array<string, MetricaPr>
     */
    private static function metricasDesdeArray(array $datos): array
    {
        $metricas = [];
        foreach (array_keys(self::NOMBRES) as $clave) {
            $metrica = $datos[$clave] ?? null;
            if (! is_array($metrica)) {
                throw new InvalidArgumentException("Falta la métrica {$clave}.");
            }
            $metricas[$clave] = new MetricaPr(
                is_numeric($metrica['valor'] ?? null) ? (float) $metrica['valor'] : null,
                is_numeric($metrica['umbral'] ?? null) ? (float) $metrica['umbral'] : null,
                ResultadoMetrica::from((string) ($metrica['resultado'] ?? '')),
            );
        }

        return $metricas;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'version' => self::VERSION,
            'estado' => $this->estado->value,
            'motivo' => $this->motivo,
            'ventana' => [
                'desde' => $this->desde->utc()->format('Y-m-d\TH:i:s\Z'),
                'hasta' => $this->hasta->utc()->format('Y-m-d\TH:i:s\Z'),
                'segundos' => $this->segundos,
            ],
            'peticiones' => $this->peticiones,
            'metricas' => array_map(fn (MetricaPr $metrica) => $metrica->toArray(), $this->metricas),
        ];
    }
}
