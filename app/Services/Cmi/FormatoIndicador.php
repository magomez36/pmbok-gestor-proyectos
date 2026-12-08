<?php

namespace App\Services\Cmi;

use App\Models\Enums\UnidadIndicador;

/** Valor de un indicador como lo lee una persona, igual en la pantalla y en el PDF (spec 010, FR-001). */
final class FormatoIndicador
{
    public const SIN_DATOS = 'Sin datos';

    public static function texto(UnidadIndicador $unidad, ?float $valor): string
    {
        if ($valor === null) {
            return self::SIN_DATOS;
        }

        return match ($unidad) {
            UnidadIndicador::Indice => number_format($valor, 2, ',', '.'),
            UnidadIndicador::Porcentaje => self::sinCeros($valor).' %',
            UnidadIndicador::Cantidad => self::sinCeros($valor),
            UnidadIndicador::Puntuacion => self::sinCeros($valor).' de 5',
            UnidadIndicador::Horas => self::sinCeros($valor).' h',
        };
    }

    /** Formato de número de una celda de Excel con la misma unidad (research D-06). */
    public static function excel(UnidadIndicador $unidad): string
    {
        return match ($unidad) {
            UnidadIndicador::Indice => '0.00',
            UnidadIndicador::Porcentaje => '0.00" %"',
            UnidadIndicador::Cantidad => '#,##0',
            UnidadIndicador::Puntuacion => '0" de 5"',
            UnidadIndicador::Horas => '0.00" h"',
        };
    }

    /** Hasta dos decimales, sin los ceros finales: 80, 12,5 u 8,25. */
    private static function sinCeros(float $valor): string
    {
        return rtrim(rtrim(number_format($valor, 2, ',', '.'), '0'), ',');
    }
}
