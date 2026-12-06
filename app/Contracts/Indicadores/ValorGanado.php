<?php

namespace App\Contracts\Indicadores;

use Carbon\CarbonImmutable;

/**
 * Valor ganado de un proyecto en una fecha de corte (contracts/indicadores.md). Importes en centavos;
 * índices en float; null cuando no se pueden calcular (división por cero o sin datos).
 */
final readonly class ValorGanado
{
    public function __construct(
        public CarbonImmutable $fechaCorte,
        /** Presupuesto a la conclusión: línea base de costo vigente, sin reserva. */
        public int $bac,
        /** Valor planificado a la fecha de corte. */
        public int $pv,
        /** Valor ganado. */
        public int $ev,
        /** Costo real. */
        public int $ac,
        /** Variación del costo: EV − AC. */
        public int $cv,
        /** Variación del cronograma: EV − PV. */
        public int $sv,
        /** Índice de desempeño del costo: EV / AC. */
        public ?float $cpi,
        /** Índice de desempeño del cronograma: EV / PV. */
        public ?float $spi,
        /** Estimación a la conclusión: BAC / CPI. */
        public ?int $eac,
        /** Estimación hasta la conclusión: EAC − AC. */
        public ?int $etc,
        /** Variación a la conclusión: BAC − EAC. */
        public ?int $vac,
    ) {}
}
