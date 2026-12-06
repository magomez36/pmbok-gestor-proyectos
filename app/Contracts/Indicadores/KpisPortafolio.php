<?php

namespace App\Contracts\Indicadores;

use Carbon\CarbonImmutable;

/**
 * KPIs agregados de un conjunto de proyectos (contracts/indicadores.md). El semáforo, el ranking y las
 * tendencias no son parte del servicio: los calculan la 005 y la 010 con el catálogo de indicadores.
 */
final readonly class KpisPortafolio
{
    /**
     * @param  array<string, KpisProyecto>  $proyectos  por proyectoId
     */
    public function __construct(
        public CarbonImmutable $fechaCorte,
        /** Σ BAC. */
        public int $presupuestoTotal,
        /** Σ AC. */
        public int $ejecutadoTotal,
        /** Σ EV. */
        public int $valorGanadoTotal,
        /** Σ EV / Σ AC. */
        public ?float $cpi,
        /** Σ EV / Σ PV. */
        public ?float $spi,
        public array $proyectos,
    ) {}
}
