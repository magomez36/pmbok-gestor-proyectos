<?php

namespace App\Console\Commands\Observabilidad;

use App\Services\Observabilidad\ConsultaMetricasPr;
use App\Services\Observabilidad\EstadoMetricasPr;
use App\Services\Observabilidad\MetricasPr;
use Illuminate\Console\Command;

/**
 * Consulta Prometheus al terminar la prueba de carga del PR y escribe el JSON de métricas
 * (spec 011, contracts/comandos.md). Códigos: 0 correcto, 1 fuera de umbral o sin datos, 2 uso o escritura.
 */
class MetricasPrCommand extends Command
{
    protected $signature = 'observabilidad:metricas-pr
        {--prometheus= : URL base de Prometheus}
        {--desde= : Inicio de la prueba de carga (epoch en segundos)}
        {--hasta= : Fin de la prueba de carga (epoch en segundos)}
        {--salida=build/monitoreo/metricas.json : Archivo JSON de salida}';

    protected $description = 'Consulta las métricas de la prueba de carga del PR y evalúa los umbrales';

    public function handle(ConsultaMetricasPr $consulta): int
    {
        $prometheus = $this->option('prometheus');
        $desde = $this->option('desde');
        $hasta = $this->option('hasta');
        $salida = (string) $this->option('salida');

        if (! is_string($prometheus) || $prometheus === '' || ! $this->esEpoch($desde) || ! $this->esEpoch($hasta) || (int) $hasta <= (int) $desde) {
            $this->error('Uso: --prometheus=<url> --desde=<epoch> --hasta=<epoch posterior a desde> [--salida=<archivo>].');

            return 2;
        }

        $metricas = $consulta->consultar($prometheus, (int) $desde, (int) $hasta);

        if (! $this->escribir($salida, $metricas)) {
            $this->error("No se pudo escribir {$salida}.");

            return 2;
        }

        $this->mostrar($metricas);

        return $metricas->estado === EstadoMetricasPr::Correcto ? 0 : 1;
    }

    private function esEpoch(mixed $valor): bool
    {
        return is_string($valor) && ctype_digit($valor);
    }

    private function escribir(string $salida, MetricasPr $metricas): bool
    {
        $carpeta = dirname($salida);
        if (! is_dir($carpeta) && ! @mkdir($carpeta, 0775, true) && ! is_dir($carpeta)) {
            return false;
        }

        $json = json_encode($metricas->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);

        return @file_put_contents($salida, $json."\n") !== false;
    }

    private function mostrar(MetricasPr $metricas): void
    {
        $etiquetas = ['latencia_p95_ms' => 'Latencia p95 (ms)', 'tasa_errores_pct' => 'Tasa de errores (%)', 'peticiones_por_segundo' => 'Peticiones por segundo', 'memoria_max_mb' => 'Memoria máxima (MB)'];

        $filas = [];
        foreach ($metricas->metricas as $clave => $metrica) {
            $filas[] = [$etiquetas[$clave], $metrica->valor ?? '—', $metrica->umbral ?? '—', $metrica->resultado->value];
        }

        $this->table(['Métrica', 'Valor', 'Umbral', 'Resultado'], $filas);
        $this->line('Peticiones: '.($metricas->peticiones ?? '—')." en {$metricas->segundos} s · estado: {$metricas->estado->value}");

        if ($metricas->motivo !== null) {
            $this->warn($metricas->motivo);
        }
    }
}
