<?php

namespace App\Services\Calidad;

/**
 * Lee el resumen de SonarQube Cloud que genera el workflow
 * (data-model.md, ResultadoPipeline.qualityGate y ResultadoPipeline.coberturaCodigoNuevo).
 */
final class LectorSonar
{
    /**
     * @return array{qualityGate: 'OK'|'ERROR'|'NONE', coberturaCodigoNuevo: float|null}
     */
    public function leer(?string $ruta): array
    {
        $datos = LectorJson::cargar($ruta) ?? [];

        $estado = data_get($datos, 'project_status.projectStatus.status');
        $qualityGate = match ($estado) {
            'OK' => 'OK',
            'ERROR' => 'ERROR',
            default => 'NONE',
        };

        return ['qualityGate' => $qualityGate, 'coberturaCodigoNuevo' => $this->coberturaNueva($datos)];
    }

    /**
     * @param  array<mixed>  $datos
     */
    private function coberturaNueva(array $datos): ?float
    {
        $medidas = data_get($datos, 'measures.component.measures');

        if (! is_array($medidas)) {
            return null;
        }

        foreach ($medidas as $medida) {
            if (data_get($medida, 'metric') !== 'new_coverage') {
                continue;
            }

            $valor = data_get($medida, 'value') ?? data_get($medida, 'period.value') ?? data_get($medida, 'periods.0.value');

            return is_numeric($valor) ? round((float) $valor, 1) : null;
        }

        return null;
    }
}
