<?php

namespace App\Services\Cmi\Exportacion;

use App\Models\Enums\UnidadIndicador;
use App\Services\Cmi\FormatoIndicador;
use App\Support\Dinero;

/** Número de un informe: texto en el PDF y número con formato en Excel (spec 010, FR-009; research D-06). */
final readonly class Cifra
{
    private function __construct(public int|float $valor, public string $texto, public string $formatoExcel) {}

    /** El valor de un indicador; si no lo hay, el mismo texto que la pantalla. */
    public static function indicador(UnidadIndicador $unidad, ?float $valor): self|string
    {
        $texto = FormatoIndicador::texto($unidad, $valor);

        return $valor === null ? $texto : new self(round($valor, 2), $texto, FormatoIndicador::excel($unidad));
    }

    public static function cantidad(int $valor): self
    {
        return new self($valor, (string) $valor, '0');
    }

    public static function dinero(int $centavos): self
    {
        return new self($centavos / 100, Dinero::formatear($centavos), '#,##0.00');
    }
}
