<?php

namespace App\Services\Calidad;

/**
 * Lee el informe JUnit de Pest (data-model.md, ResultadoPipeline.tests).
 */
final class LectorJunit
{
    /**
     * @return array{total: int, superados: int, fallidos: int, omitidos: int}|null
     */
    public function leer(?string $ruta): ?array
    {
        $xml = LectorXml::cargar($ruta);
        $suite = $xml?->testsuite[0];

        if ($suite === null) {
            return null;
        }

        $total = (int) $suite['tests'];
        $fallidos = (int) $suite['failures'] + (int) $suite['errors'];
        $omitidos = (int) $suite['skipped'];

        return [
            'total' => $total,
            'superados' => max(0, $total - $fallidos - $omitidos),
            'fallidos' => $fallidos,
            'omitidos' => $omitidos,
        ];
    }
}
