<?php

namespace App\Services\Ejecucion;

use InvalidArgumentException;

/**
 * Horas trabajadas escritas con coma decimal ("2,5"), de más de 0 a 24 con hasta dos decimales (spec 007, FR-011;
 * research D-11).
 */
final class Horas
{
    public const MAXIMO = 24.0;

    private const PATRON = '/^\d{1,2}(?:,\d{1,2})?$/';

    public static function esValido(string $texto): bool
    {
        $texto = trim($texto);

        if (preg_match(self::PATRON, $texto) !== 1) {
            return false;
        }

        $horas = (float) str_replace(',', '.', $texto);

        return $horas > 0 && $horas <= self::MAXIMO;
    }

    public static function aNumero(string $texto): float
    {
        if (! self::esValido($texto)) {
            throw new InvalidArgumentException("«{$texto}» no son horas válidas: de 0,01 a 24 con coma decimal.");
        }

        return (float) str_replace(',', '.', trim($texto));
    }

    /** Valor para el campo del formulario: "2,5" u "8". */
    public static function aTexto(float $horas): string
    {
        return str_replace('.', ',', rtrim(rtrim(number_format($horas, 2, '.', ''), '0'), '.'));
    }
}
