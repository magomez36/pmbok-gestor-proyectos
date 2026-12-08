<?php

namespace App\Services\Calidad;

use App\Services\Observabilidad\MetricasPr;

/**
 * Lee el JSON de `observabilidad:metricas-pr` para el comentario del PR (spec 011, data-model.md §2).
 * Devuelve null si falta, está mal formado o no sigue el contrato.
 */
final class LectorMonitoreo
{
    public function leer(?string $ruta): ?MetricasPr
    {
        return MetricasPr::desdeArray(LectorJson::cargar($ruta));
    }
}
