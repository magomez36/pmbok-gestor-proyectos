<?php

namespace App\Services\Calidad;

/**
 * Genera el Markdown del comentario del PR (contracts/comandos-calidad.md, "Formato del comentario").
 */
final class ResumenPr
{
    public const MARCADOR = '<!-- pmbok-ci-resumen -->';

    private const NO_DISPONIBLE = '⚪ No disponible';

    /** @var array<string, string> paso => texto de la tabla */
    public const PASOS = [
        'pint' => 'Formato (Pint)',
        'larastan' => 'Análisis estático (Larastan)',
        'estilos' => 'Colores del sistema de diseño',
        'tests' => 'Tests (Pest)',
        'sonar' => 'SonarQube Cloud',
        'issues' => 'Issues nuevos de SonarQube',
        'marcas' => 'Marca de no verificado',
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
            return 'no disponible';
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
        return $valor === null ? 'no disponible' : number_format($valor, 1, ',', '.').' %';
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
