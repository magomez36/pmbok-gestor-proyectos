<?php

namespace App\Services\Control;

/**
 * Importe en dólares en formato español (coma decimal y puntos de miles opcionales) con signo, porque un cambio puede
 * reducir el costo (spec 008, FR-007). Se convierte a centavos a partir del texto, sin pasar por float.
 */
final class ImporteConSigno
{
    private const PATRON = '/^([-−])?(\d{1,3}(?:\.\d{3})+|\d{1,10})(?:,(\d{1,2}))?$/u';

    /** Centavos, o null si el texto no es un importe. */
    public static function aCentavos(string $texto): ?int
    {
        if (preg_match(self::PATRON, trim($texto), $partes) !== 1) {
            return null;
        }

        $enteros = str_replace('.', '', $partes[2]);
        if (strlen($enteros) > 10) {
            return null;
        }

        $centavos = (int) $enteros * 100 + (int) str_pad($partes[3] ?? '', 2, '0');

        return $partes[1] === '' ? $centavos : -$centavos;
    }

    /** Valor para el campo del formulario: "-1200,50". */
    public static function desdeCentavos(int $centavos): string
    {
        return ($centavos < 0 ? '-' : '').number_format(abs($centavos) / 100, 2, ',', '');
    }
}
