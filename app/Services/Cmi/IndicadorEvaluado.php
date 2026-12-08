<?php

namespace App\Services\Cmi;

use App\Models\IndicadorKpi;

/** Un indicador de un proyecto con su valor, su semáforo y su tendencia (spec 010, FR-001, FR-003). */
final readonly class IndicadorEvaluado
{
    /** @param  Semaforo|null  $semaforo  null si no hay valor */
    public function __construct(
        public IndicadorKpi $definicion,
        public ?float $valor,
        public ?Semaforo $semaforo,
        public Tendencia $tendencia,
    ) {}

    /** Un valor, una meta o una medición con la unidad del indicador. */
    public function texto(?float $valor): string
    {
        return FormatoIndicador::texto($this->definicion->unidad, $valor);
    }
}
