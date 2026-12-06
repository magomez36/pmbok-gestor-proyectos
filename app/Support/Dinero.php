<?php

namespace App\Support;

/**
 * Importes de dinero (spec 003, research D-08). Se guardan como enteros en centavos de USD y se
 * muestran con el formato de Ecuador: "$ 12.345,67".
 */
final class Dinero
{
    public static function formatear(int $centavos): string
    {
        $signo = $centavos < 0 ? '-' : '';

        return $signo.'$ '.number_format(abs($centavos) / 100, 2, ',', '.');
    }

    /** Importe con decimales (p. ej. de un formulario) a centavos, redondeado. */
    public static function aCentavos(float $importe): int
    {
        return (int) round($importe * 100);
    }
}
