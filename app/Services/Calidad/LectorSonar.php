<?php

namespace App\Services\Calidad;

/**
 * Lee el resumen de SonarQube Cloud que genera el workflow
 * (data-model.md, ResultadoPipeline.qualityGate y ResultadoPipeline.coberturaCodigoNuevo; y, desde la
 * spec 003, los issues nuevos de api/issues/search en la clave `issues`, research D-24).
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
     * Issues nuevos del análisis (en un PR, solo los del código del PR), o null si no hay datos.
     */
    public function issues(?string $ruta): ?IssuesSonar
    {
        $respuesta = data_get(LectorJson::cargar($ruta) ?? [], 'issues');
        $total = data_get($respuesta, 'paging.total', data_get($respuesta, 'total'));
        $issues = data_get($respuesta, 'issues');

        if (! is_numeric($total) || ! is_array($issues)) {
            return null;
        }

        $lista = [];
        foreach ($issues as $issue) {
            if (! is_array($issue)) {
                continue;
            }

            $componente = (string) ($issue['component'] ?? '');
            $linea = $issue['line'] ?? null;
            $lista[] = new IssueSonar(
                (string) ($issue['severity'] ?? data_get($issue, 'impacts.0.severity') ?? 'SIN SEVERIDAD'),
                (string) ($issue['message'] ?? ''),
                str_contains($componente, ':') ? substr($componente, strpos($componente, ':') + 1) : $componente,
                is_numeric($linea) ? (int) $linea : null,
            );
        }

        return new IssuesSonar((int) $total, $lista);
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
