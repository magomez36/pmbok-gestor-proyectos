<?php

namespace App\Services\Planificacion;

use App\Services\Inicio\ImporteEnTexto;
use InvalidArgumentException;

/**
 * Importe en dólares escrito en formato español que, a diferencia del presupuesto del acta, admite el cero
 * (costo por hora de un miembro, valor planificado de un hito). Spec 006, research D-11: delega el formato,
 * el máximo y la conversión a centavos sin `float` en `ImporteEnTexto` de la spec 004.
 */
final class Importe
{
    private const CERO = '/^0+(?:,0{1,2})?$/';

    public static function esValido(string $texto): bool
    {
        return self::esCero($texto) || ImporteEnTexto::esValido($texto);
    }

    public static function aCentavos(string $texto): int
    {
        if (self::esCero($texto)) {
            return 0;
        }

        if (! ImporteEnTexto::esValido($texto)) {
            throw new InvalidArgumentException("«{$texto}» no es un importe en formato español.");
        }

        return ImporteEnTexto::aCentavos($texto);
    }

    /** Valor para el campo del formulario: "45000,50". */
    public static function desdeCentavos(int $centavos): string
    {
        return ImporteEnTexto::desdeCentavos($centavos);
    }

    private static function esCero(string $texto): bool
    {
        return preg_match(self::CERO, trim($texto)) === 1;
    }
}
