<?php

namespace App\Services\Planificacion;

use Carbon\CarbonImmutable;

/**
 * Escala de tiempo del diagrama de Gantt (spec 006, FR-014; research D-14): de la primera fecha de inicio a la última
 * de fin, cada barra con su margen y su ancho en porcentaje del rango (los dos días extremos incluidos), y las marcas
 * del comienzo de cada mes. Solo aritmética: la vista solo coloca las barras.
 */
final class PlanoGantt
{
    private const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    /**
     * @param  list<array{id: string, inicio: CarbonImmutable, fin: CarbonImmutable}>  $actividades  días del calendario (medianoche UTC)
     * @return array{desde: CarbonImmutable|null, hasta: CarbonImmutable|null, dias: int, barras: array<string, array{margen: float, ancho: float}>, meses: list<array{etiqueta: string, posicion: float}>}
     */
    public static function para(array $actividades): array
    {
        if ($actividades === []) {
            return ['desde' => null, 'hasta' => null, 'dias' => 0, 'barras' => [], 'meses' => []];
        }

        $desde = min(array_column($actividades, 'inicio'));
        $hasta = max(array_column($actividades, 'fin'));
        $dias = (int) $desde->diffInDays($hasta) + 1;
        $porcentaje = fn (float $valor) => round($valor / $dias * 100, 2);

        $barras = [];
        foreach ($actividades as $actividad) {
            $barras[$actividad['id']] = [
                'margen' => $porcentaje((int) $desde->diffInDays($actividad['inicio'])),
                'ancho' => $porcentaje((int) $actividad['inicio']->diffInDays($actividad['fin']) + 1),
            ];
        }

        $meses = [['etiqueta' => self::etiqueta($desde), 'posicion' => 0.0]];
        for ($mes = $desde->startOfMonth()->addMonth(); $mes <= $hasta; $mes = $mes->addMonth()) {
            $meses[] = ['etiqueta' => self::etiqueta($mes), 'posicion' => $porcentaje((int) $desde->diffInDays($mes))];
        }

        return ['desde' => $desde, 'hasta' => $hasta, 'dias' => $dias, 'barras' => $barras, 'meses' => $meses];
    }

    private static function etiqueta(CarbonImmutable $fecha): string
    {
        return self::MESES[$fecha->month - 1].' '.$fecha->year;
    }
}
