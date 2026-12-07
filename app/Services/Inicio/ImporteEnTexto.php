<?php

namespace App\Services\Inicio;

use InvalidArgumentException;

/**
 * Importe en dólares escrito en formato español (coma decimal y puntos de miles opcionales), como el
 * presupuesto preliminar del acta (spec 004, research D-10). Se convierte a centavos enteros a partir
 * del texto, sin pasar por `float`, porque el dinero se guarda en centavos (contrato de la 003, D-08).
 */
final class ImporteEnTexto
{
    /** 1.000 millones de dólares, en centavos. */
    public const MAXIMO_CENTAVOS = 100_000_000_000;

    private const PATRON = '/^(?:\d{1,3}(?:\.\d{3})+|\d+)(?:,(\d{1,2}))?$/';

    public static function esValido(string $texto): bool
    {
        $centavos = self::interpretar($texto);

        return $centavos !== null && $centavos > 0 && $centavos <= self::MAXIMO_CENTAVOS;
    }

    public static function aCentavos(string $texto): int
    {
        if (! self::esValido($texto)) {
            throw new InvalidArgumentException("«{$texto}» no es un importe positivo en formato español.");
        }

        return (int) self::interpretar($texto);
    }

    /** Valor para el campo del formulario: "45000,50". */
    public static function desdeCentavos(int $centavos): string
    {
        return intdiv($centavos, 100).','.str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
    }

    private static function interpretar(string $texto): ?int
    {
        $texto = trim($texto);

        if (preg_match(self::PATRON, $texto, $partes) !== 1) {
            return null;
        }

        [$enteros] = explode(',', str_replace('.', '', $texto));
        $decimales = str_pad($partes[1] ?? '', 2, '0');

        // Más de 12 cifras enteras ya supera el máximo: se evita desbordar el entero.
        if (strlen(ltrim($enteros, '0')) > 12) {
            return PHP_INT_MAX;
        }

        return (int) $enteros * 100 + (int) $decimales;
    }
}
