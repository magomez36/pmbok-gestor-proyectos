<?php

namespace App\Services\Control\Indicadores;

use App\Contracts\Indicadores\ValorGanado;
use Carbon\CarbonImmutable;

/**
 * Fórmulas del valor ganado (spec 008, FR-001; research D-05, D-06). Solo aritmética: no lee la base de datos.
 */
final class CalculoValorGanado
{
    /**
     * @param  int|null  $bac  presupuesto de la línea base de costo vigente; null si no hay
     * @param  list<array{inicio: string, fin: string, valor: int, avance: int, inicio_real: string|null}>  $actividades  de la línea base de cronograma vigente; días AAAA-MM-DD
     */
    public static function calcular(CarbonImmutable $fechaCorte, ?int $bac, array $actividades, int $ac): ValorGanado
    {
        $corte = $fechaCorte->toDateString();
        $pv = 0;
        $ev = 0;

        foreach ($bac === null ? [] : $actividades as $actividad) {
            $pv += (int) round($actividad['valor'] * self::fraccionPlanificada($actividad['inicio'], $actividad['fin'], $corte));
            $ev += self::empezoDespues($actividad['inicio_real'], $corte) ? 0 : (int) round($actividad['valor'] * $actividad['avance'] / 100);
        }

        $bac ??= 0;
        $cpi = $ac > 0 && $bac > 0 ? $ev / $ac : null;
        // BAC / CPI, sin pasar por el CPI redondeado.
        $eac = $cpi > 0 ? (int) round($bac * $ac / $ev) : null;

        return new ValorGanado(
            fechaCorte: $fechaCorte,
            bac: $bac,
            pv: $pv,
            ev: $ev,
            ac: $ac,
            cv: $ev - $ac,
            sv: $ev - $pv,
            cpi: $cpi === null ? null : (float) $cpi,
            spi: $pv > 0 ? (float) ($ev / $pv) : null,
            eac: $eac,
            etc: $eac === null ? null : $eac - $ac,
            vac: $eac === null ? null : $bac - $eac,
        );
    }

    /** Parte de la actividad que ya debía estar hecha: días transcurridos entre duración, los dos con el día de inicio. */
    private static function fraccionPlanificada(string $inicio, string $fin, string $corte): float
    {
        return match (true) {
            $corte < $inicio => 0.0,
            $corte >= $fin => 1.0,
            default => self::dias($inicio, $corte) / self::dias($inicio, $fin),
        };
    }

    private static function dias(string $desde, string $hasta): int
    {
        return (int) CarbonImmutable::parse($desde, 'UTC')->diffInDays(CarbonImmutable::parse($hasta, 'UTC')) + 1;
    }

    private static function empezoDespues(?string $inicioReal, string $corte): bool
    {
        return $inicioReal !== null && $inicioReal > $corte;
    }
}
