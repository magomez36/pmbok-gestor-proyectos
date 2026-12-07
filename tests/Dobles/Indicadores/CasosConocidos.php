<?php

namespace Tests\Dobles\Indicadores;

use App\Contracts\Indicadores\KpisProyecto;
use App\Contracts\Indicadores\ValorGanado;
use Carbon\CarbonImmutable;

/**
 * Casos de valor ganado calculados a mano (spec 003, contracts/indicadores.md; research D-17), con un
 * BAC de 100 000,00 USD. Los usan el doble y los tests de las specs 005 y 010. Un test de la 003
 * comprueba que cumplen las fórmulas estándar, para que el doble no contradiga a la implementación real.
 */
final class CasosConocidos
{
    public const BAC = 10_000_000;

    /** En plan: CPI 1,0417 y SPI 1,00 (verde). */
    public static function enPlan(string $proyectoId, ?CarbonImmutable $fechaCorte = null): KpisProyecto
    {
        return self::kpis($proyectoId, $fechaCorte, pv: 5_000_000, ev: 5_000_000, ac: 4_800_000);
    }

    /** Sobrecosto: CPI 0,80 y SPI 0,90 (rojo). */
    public static function sobrecosto(string $proyectoId, ?CarbonImmutable $fechaCorte = null): KpisProyecto
    {
        return self::kpis($proyectoId, $fechaCorte, pv: 5_000_000, ev: 4_500_000, ac: 5_625_000);
    }

    /** Retrasado: CPI 1,00 y SPI 0,90 (amarillo). */
    public static function retrasado(string $proyectoId, ?CarbonImmutable $fechaCorte = null): KpisProyecto
    {
        return self::kpis($proyectoId, $fechaCorte, pv: 5_000_000, ev: 4_500_000, ac: 4_500_000);
    }

    /** Valor ganado con las fórmulas estándar, redondeando los importes a centavos. */
    public static function valorGanado(CarbonImmutable $fechaCorte, int $bac, int $pv, int $ev, int $ac): ValorGanado
    {
        $cpi = $ac > 0 ? $ev / $ac : null;
        $spi = $pv > 0 ? $ev / $pv : null;
        $eac = $cpi !== null && $cpi > 0 ? (int) round($bac / $cpi) : null;

        return new ValorGanado(
            fechaCorte: $fechaCorte,
            bac: $bac,
            pv: $pv,
            ev: $ev,
            ac: $ac,
            cv: $ev - $ac,
            sv: $ev - $pv,
            cpi: $cpi,
            spi: $spi,
            eac: $eac,
            etc: $eac === null ? null : $eac - $ac,
            vac: $eac === null ? null : $bac - $eac,
        );
    }

    private static function kpis(string $proyectoId, ?CarbonImmutable $fechaCorte, int $pv, int $ev, int $ac): KpisProyecto
    {
        $vg = self::valorGanado($fechaCorte ?? CarbonImmutable::today(), self::BAC, $pv, $ev, $ac);

        return new KpisProyecto(
            proyectoId: $proyectoId,
            valorGanado: $vg,
            cpi: $vg->cpi,
            desviacionPresupuesto: $vg->ev > 0 ? round(($vg->ac - $vg->ev) / $vg->ev * 100, 2) : null,
            eacFrenteBac: $vg->eac === null ? null : round($vg->eac / $vg->bac, 4),
            entregablesAceptados: 80.0,
            satisfaccionSponsor: 4.0,
            incidentesClienteAbiertos: 1,
            spi: $vg->spi,
            hitosCumplidos: 75.0,
            cambiosAprobados: 1,
            cambiosRechazados: 0,
            riesgosAltosAbiertos: 1,
            leccionesRegistradas: 2,
            horasCapacitacion: 8.0,
            rotacionEquipo: 0.0,
        );
    }
}
