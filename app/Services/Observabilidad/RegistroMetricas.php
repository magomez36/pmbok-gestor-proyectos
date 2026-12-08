<?php

namespace App\Services\Observabilidad;

use Illuminate\Container\Attributes\Singleton;
use Prometheus\CollectorRegistry;
use Prometheus\Exception\StorageException;
use Prometheus\RenderTextFormat;
use Prometheus\Storage\Adapter;
use Prometheus\Storage\APCng;
use Prometheus\Storage\InMemory;

/**
 * Métricas de la aplicación en formato Prometheus (spec 011, data-model.md §1).
 *
 * Es el único punto que conoce la librería de Prometheus: nombres, etiquetas y buckets se
 * definen aquí. En el servidor web usa APCu, compartido por todos los hilos de FrankenPHP; en la
 * consola y los tests, memoria (research D-07). Las etiquetas tienen valores acotados (D-08): el contador lleva la ruta,
 * el método y la clase; el histograma solo el área (primer segmento del nombre de la ruta), para que sus series no
 * crezcan con cada pantalla nueva de las specs 004-012 (D-08, actualizada con el fix de cardinalidad).
 */
#[Singleton]
final class RegistroMetricas
{
    public const ESPACIO = 'pmbok';

    /** @var list<string> */
    public const SERIES = [
        'pmbok_http_peticiones_total',
        'pmbok_http_duracion_segundos',
        'pmbok_memoria_residente_bytes',
        'pmbok_memoria_limite_bytes',
        'pmbok_info',
    ];

    /** @var list<float> */
    public const BUCKETS = [0.025, 0.05, 0.1, 0.25, 0.5, 1.0, 2.5, 5.0, 10.0];

    /** @var list<string> */
    public const METODOS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD'];

    private readonly CollectorRegistry $registro;

    public function __construct(
        private readonly LectorMemoria $memoria,
        ?Adapter $almacen = null,
    ) {
        $this->registro = new CollectorRegistry($almacen ?? self::crearAlmacen(), false);
    }

    /**
     * Almacén según `observabilidad.metricas.almacen`: auto, apcu o memoria.
     *
     * @throws StorageException si se pide APCu y no está activo
     */
    public static function crearAlmacen(): Adapter
    {
        $almacen = config('observabilidad.metricas.almacen');
        $apcuActivo = extension_loaded('apcu') && apcu_enabled();

        if ($almacen === 'apcu' || ($almacen === 'auto' && $apcuActivo)) {
            return new APCng((string) config('observabilidad.metricas.prefijo_apcu', self::ESPACIO));
        }

        return new InMemory;
    }

    /**
     * Área de la aplicación a la que pertenece una ruta: el primer segmento de su nombre (`planificacion.equipo.index` →
     * `planificacion`) o de su patrón (`_prueba/sin-nombre/{id}` → `_prueba`); `sin_ruta` si no coincide ninguna.
     * Hay tantas áreas como archivos de rutas (unas 20), no tantas como rutas.
     */
    public static function area(string $ruta): string
    {
        $area = strtok($ruta, './');

        return $area === false || $area === '' ? 'sin_ruta' : $area;
    }

    public static function clase(int $estado): string
    {
        return intdiv($estado, 100).'xx';
    }

    public static function metodo(string $metodo): string
    {
        $metodo = strtoupper($metodo);

        return in_array($metodo, self::METODOS, true) ? $metodo : 'OTROS';
    }

    public function registrarPeticion(string $ruta, string $metodo, int $estado, float $segundos): void
    {
        $metodo = self::metodo($metodo);

        $this->registro
            ->getOrRegisterCounter(self::ESPACIO, 'http_peticiones_total', 'Peticiones HTTP atendidas por ruta, método y clase de resultado.', ['ruta', 'metodo', 'clase'])
            ->inc([$ruta, $metodo, self::clase($estado)]);

        $this->registro
            ->getOrRegisterHistogram(self::ESPACIO, 'http_duracion_segundos', 'Duración de las peticiones HTTP por área de la aplicación.', ['area'], self::BUCKETS)
            ->observe($segundos, [self::area($ruta)]);
    }

    /** Texto de exposición de Prometheus con la memoria y la versión del momento de la lectura. */
    public function exponer(): string
    {
        $this->registro
            ->getOrRegisterGauge(self::ESPACIO, 'memoria_residente_bytes', 'Memoria residente del proceso de la aplicación.')
            ->set($this->memoria->residenteBytes());

        $limiteMb = (int) config('observabilidad.memoria_limite_mb', 0);
        if ($limiteMb > 0) {
            $this->registro
                ->getOrRegisterGauge(self::ESPACIO, 'memoria_limite_bytes', 'Límite de memoria del entorno.')
                ->set($limiteMb * 1024 * 1024);
        }

        $commit = config('app.commit');
        $this->registro
            ->getOrRegisterGauge(self::ESPACIO, 'info', 'Versión, commit y entorno de la aplicación en ejecución.', ['version', 'commit', 'entorno'])
            ->set(1, [
                (string) config('app.version'),
                is_string($commit) && $commit !== '' ? $commit : 'desconocido',
                (string) app()->environment(),
            ]);

        return (new RenderTextFormat)->render($this->registro->getMetricFamilySamples());
    }
}
