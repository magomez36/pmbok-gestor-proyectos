<?php

namespace App\Services\Calidad;

/**
 * Lee la cobertura global del informe Clover (data-model.md, ResultadoPipeline.coberturaGlobal).
 */
final class LectorClover
{
    public function leer(?string $ruta): ?float
    {
        $metricas = LectorXml::cargar($ruta)?->project->metrics;

        if ($metricas === null || ! isset($metricas['statements'])) {
            return null;
        }

        $sentencias = (int) $metricas['statements'];

        if ($sentencias === 0) {
            return 0.0;
        }

        return round((int) $metricas['coveredstatements'] * 100 / $sentencias, 1);
    }
}
