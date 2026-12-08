<?php

namespace App\Services\Calidad;

use App\Services\Observabilidad\MetricaPr;
use App\Services\Observabilidad\MetricasPr;
use App\Services\Observabilidad\ResultadoMetrica;

/**
 * Genera el Markdown del comentario del PR (contracts/comandos-calidad.md, "Formato del comentario").
 */
final class ResumenPr
{
    public const MARCADOR = '<!-- pmbok-ci-resumen -->';

    private const NO_DISPONIBLE = '⚪ No disponible';

    private const VALOR_NO_DISPONIBLE = 'no disponible';

    /** @var array<string, string> paso => texto de la tabla */
    public const PASOS = [
        'pint' => 'Formato (Pint)',
        'larastan' => 'Análisis estático (Larastan)',
        'estilos' => 'Colores del sistema de diseño',
        'tests' => 'Tests (Pest)',
        'sonar' => 'SonarQube Cloud',
        'issues' => 'Issues nuevos de SonarQube',
        'reglas' => 'Reglas de alerta (promtool)',
        'monitoreo' => 'Monitoreo (Prometheus y Grafana)',
        'marcas' => 'Marca de no verificado',
    ];

    /** @var array<string, array{string, string}> métrica => [nombre, unidad] (spec 011) */
    private const METRICAS = [
        'latencia_p95_ms' => ['Latencia p95', ' ms'],
        'tasa_errores_pct' => ['Tasa de errores', ' %'],
        'peticiones_por_segundo' => ['Peticiones por segundo', ''],
        'memoria_max_mb' => ['Memoria máxima', ' MB'],
    ];

    public function generar(ResultadoPipeline $resultado): string
    {
        $lineas = [
            self::MARCADOR,
            '## Resultado del pipeline de calidad',
            '',
            '| Paso | Resultado |',
            '|---|---|',
        ];

        foreach (self::PASOS as $paso => $etiqueta) {
            $lineas[] = "| {$etiqueta} | {$this->resultadoPaso($paso, $resultado)} |";
        }

        $lineas[] = '';
        $lineas[] = '**Tests:** '.$this->tests($resultado->tests);
        $lineas[] = '**Cobertura global:** '.$this->porcentaje($resultado->coberturaGlobal);
        $lineas[] = '**Cobertura del código nuevo:** '.$this->porcentaje($resultado->coberturaCodigoNuevo);
        $lineas[] = '**Quality Gate:** '.$this->qualityGate($resultado);
        array_push($lineas, '', ...$this->monitoreo($resultado));

        $issues = $resultado->issuesSonar;
        if ($issues !== null && $issues->total > 0) {
            $lineas[] = '';
            $lineas[] = "<details><summary>Issues nuevos de SonarQube ({$issues->total})</summary>";
            $lineas[] = '';
            foreach ($issues->lista as $issue) {
                $lineas[] = "- **{$issue->severidad}** {$issue->mensaje} (`{$issue->ubicacion()}`)";
            }
            if ($issues->total > count($issues->lista)) {
                $lineas[] = '- … y '.($issues->total - count($issues->lista)).' más';
            }
            if ($resultado->enlaceIssues !== null) {
                $lineas[] = '';
                $lineas[] = "[Ver los issues del PR en SonarQube Cloud]({$resultado->enlaceIssues})";
            }
            $lineas[] = '';
            $lineas[] = '</details>';
        }

        if ($resultado->marcas !== []) {
            $lineas[] = '';
            $lineas[] = '<details><summary>Apariciones de la marca ('.count($resultado->marcas).')</summary>';
            $lineas[] = '';
            foreach ($resultado->marcas as $marca) {
                $lineas[] = "- `{$marca->archivo}:{$marca->linea}`";
            }
            $lineas[] = '';
            $lineas[] = '</details>';
        }

        return implode("\n", $lineas)."\n";
    }

    private function resultadoPaso(string $paso, ResultadoPipeline $resultado): string
    {
        $estado = $resultado->pasos[$paso] ?? null;
        $marcas = count($resultado->marcas);
        $issues = $resultado->issuesSonar;
        $ejecutado = ! in_array($estado, ['skipped', 'cancelled'], true);

        return match (true) {
            $paso === 'issues' && $ejecutado && $issues === null => self::NO_DISPONIBLE,
            $paso === 'issues' && $ejecutado && $issues->total === 0 => '✅ 0',
            $paso === 'issues' && $ejecutado => '❌ '.$issues->total,
            $paso === 'marcas' && $estado === 'success' => '✅ Sin apariciones',
            $paso === 'marcas' && $estado === 'failure' && $marcas > 0 => "❌ {$marcas} ".($marcas === 1 ? 'aparición' : 'apariciones'),
            $estado === 'success' => '✅ Correcto',
            $estado === 'failure' => '❌ Falló',
            ! $ejecutado => '⏭️ No ejecutado',
            default => self::NO_DISPONIBLE,
        };
    }

    /**
     * @param  array{total: int, superados: int, fallidos: int, omitidos: int}|null  $tests
     */
    private function tests(?array $tests): string
    {
        if ($tests === null) {
            return self::VALOR_NO_DISPONIBLE;
        }

        return sprintf(
            '%d en total · %s · %s · %s',
            $tests['total'],
            $this->contar($tests['superados'], 'superado', 'superados'),
            $this->contar($tests['fallidos'], 'fallido', 'fallidos'),
            $this->contar($tests['omitidos'], 'omitido', 'omitidos'),
        );
    }

    private function contar(int $n, string $singular, string $plural): string
    {
        return $n.' '.($n === 1 ? $singular : $plural);
    }

    private function porcentaje(?float $valor): string
    {
        return $valor === null ? self::VALOR_NO_DISPONIBLE : number_format($valor, 1, ',', '.').' %';
    }

    /**
     * Sección "Monitoreo del entorno temporal" (spec 011, contracts/comandos.md → calidad:resumen-pr).
     *
     * @return list<string>
     */
    private function monitoreo(ResultadoPipeline $resultado): array
    {
        $lineas = ['### Monitoreo del entorno temporal', ''];
        $ejecucion = $resultado->enlaceEjecucion === null ? '' : " · [Ejecución del pipeline]({$resultado->enlaceEjecucion})";
        $monitoreo = $resultado->monitoreo;

        $motivoPaso = $resultado->motivoMonitoreo === null || trim($resultado->motivoMonitoreo) === ''
            ? null
            : trim($resultado->motivoMonitoreo);

        if ($monitoreo === null) {
            $lineas[] = 'Monitoreo no disponible: '.($motivoPaso ?? 'el entorno temporal no se ejecutó o no arrancó').'. Revisa la ejecución.'.$ejecucion;

            return $lineas;
        }

        $lineas[] = '| Métrica | Valor | Umbral | Resultado |';
        $lineas[] = '|---|---|---|---|';
        foreach (self::METRICAS as $clave => [$nombre, $unidad]) {
            $metrica = $monitoreo->metricas[$clave];
            $lineas[] = "| {$nombre} | {$this->valorMetrica($metrica, $unidad)} | {$this->umbral($metrica, $unidad)} | {$this->resultadoMetrica($metrica)} |";
        }

        $lineas[] = '';
        // El motivo de las métricas y, si el pipeline lo indica, el paso que falló (por ejemplo, k6 con las
        // métricas dentro de umbral).
        $motivos = array_values(array_filter([$monitoreo->motivo, $motivoPaso], fn (?string $motivo) => $motivo !== null));
        if ($motivos !== []) {
            $lineas[] = '**Motivo:** '.ucfirst(implode('; ', $motivos));
            $lineas[] = '';
        }

        $captura = $resultado->enlaceCaptura === null
            ? 'Captura del panel no disponible'
            : "[Captura del panel de Grafana]({$resultado->enlaceCaptura})";
        $lineas[] = "{$this->peticiones($monitoreo)} en {$monitoreo->segundos} s · {$captura}{$ejecucion}";

        return $lineas;
    }

    private function peticiones(MetricasPr $monitoreo): string
    {
        return $monitoreo->peticiones === null
            ? 'Peticiones no disponibles'
            : number_format($monitoreo->peticiones, 0, ',', '.').' peticiones';
    }

    private function valorMetrica(MetricaPr $metrica, string $unidad): string
    {
        return $metrica->valor === null ? self::VALOR_NO_DISPONIBLE : number_format($metrica->valor, 1, ',', '.').$unidad;
    }

    private function umbral(MetricaPr $metrica, string $unidad): string
    {
        if ($metrica->umbral === null) {
            return '—';
        }

        $decimales = fmod($metrica->umbral, 1.0) === 0.0 ? 0 : 1;

        return '≤ '.number_format($metrica->umbral, $decimales, ',', '.').$unidad;
    }

    private function resultadoMetrica(MetricaPr $metrica): string
    {
        return match ($metrica->resultado) {
            ResultadoMetrica::Dentro => '✅ Dentro',
            ResultadoMetrica::Fuera => '❌ Fuera',
            ResultadoMetrica::Informativa => 'ℹ️ Informativa',
            ResultadoMetrica::NoDisponible => self::NO_DISPONIBLE,
        };
    }

    private function qualityGate(ResultadoPipeline $resultado): string
    {
        $texto = match ($resultado->qualityGate) {
            'OK' => '✅ Aprobado',
            'ERROR' => '❌ No aprobado',
            default => self::NO_DISPONIBLE,
        };

        if ($resultado->enlaceSonar === null) {
            return $texto;
        }

        return "{$texto} · [Ver detalle en SonarQube Cloud]({$resultado->enlaceSonar})";
    }
}
