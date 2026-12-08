<?php

namespace App\Services\Control\Indicadores;

use App\Models\Enums\SentidoIndicador;
use App\Models\IndicadorKpi;

/** Color de un valor según los umbrales de su indicador en el catálogo (spec 008, FR-002; research D-10). */
final class SemaforoIndicador
{
    /** @return 'verde'|'amarillo'|'rojo'|null null si no hay valor */
    public static function color(IndicadorKpi $indicador, ?float $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        // Se compara lo mismo que se ve, con dos decimales.
        $valor = round($valor, 2);
        $alcanza = fn (float $umbral) => $indicador->sentido === SentidoIndicador::MayorEsMejor ? $valor >= $umbral : $valor <= $umbral;

        return match (true) {
            $alcanza($indicador->umbral_verde) => 'verde',
            $alcanza($indicador->umbral_amarillo) => 'amarillo',
            default => 'rojo',
        };
    }
}
