<?php

namespace App\Services\Cmi;

use App\Contracts\Indicadores\KpisProyecto;
use Carbon\CarbonImmutable;

/**
 * CPI y SPI de un proyecto con dos decimales, los mismos que se muestran y se comparan con los umbrales
 * (spec 005, data-model.md → Desempeno; research D-01). null cuando no hay dato.
 */
final readonly class Desempeno
{
    private const DECIMALES = 2;

    public ?float $cpi;

    public ?float $spi;

    /**
     * @param  CarbonImmutable|null  $fechaCorte  día de los datos, en la zona de presentación (research D-13)
     * @param  KpisProyecto|null  $kpis  todos los indicadores del proyecto, si los calculó el servicio (spec 010, D-01)
     */
    public function __construct(?float $cpi, ?float $spi, public ?CarbonImmutable $fechaCorte = null, public ?KpisProyecto $kpis = null)
    {
        $this->cpi = $cpi === null ? null : round($cpi, self::DECIMALES);
        $this->spi = $spi === null ? null : round($spi, self::DECIMALES);
    }

    /** El peor de los dos índices; null si no hay ninguno. */
    public function indiceMasBajo(): ?float
    {
        $indices = array_filter([$this->cpi, $this->spi], fn (?float $indice) => $indice !== null);

        return $indices === [] ? null : min($indices);
    }
}
