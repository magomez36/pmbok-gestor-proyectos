<?php

namespace App\Services\Inicio;

use App\Support\Fechas;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Fechas de la fase de Inicio (spec 004, research D-11).
 *
 * - **Días del calendario** (fechas preliminares del acta): el contrato de la 003 los guarda a medianoche UTC
 *   con el cast `immutable_date`, que al leer siempre devuelve la medianoche UTC (`startOfDay()`). `x-ui.fecha`
 *   los convertiría a la zona de presentación y se verían un día antes. `diaVisible()` es el **único** sitio
 *   donde se ajustan para mostrarlos: el mismo año, mes y día a medianoche de la zona de presentación.
 * - **Fecha de la aprobación**: se guarda a las 12:00 UTC del día escrito, así se ve el mismo día en cualquier
 *   zona de UTC-11 a UTC+11 (Ecuador incluido) sin ningún ajuste.
 */
final class FechasInicio
{
    /** Día escrito por la persona (AAAA-MM-DD) a medianoche UTC, como lo guarda el contrato de la 003. */
    public static function diaDelCalendario(string $dia): CarbonImmutable
    {
        return self::interpretar($dia)->startOfDay();
    }

    /** Día del calendario guardado, listo para `x-ui.fecha` con `formato="fecha"`: se ve el mismo día. */
    public static function diaVisible(?DateTimeInterface $dia): ?CarbonImmutable
    {
        if ($dia === null) {
            return null;
        }

        $utc = CarbonImmutable::instance($dia)->utc();

        return CarbonImmutable::create($utc->year, $utc->month, $utc->day, 0, 0, 0, Fechas::zona());
    }

    /** ISO 8601 UTC de las 12:00 del día escrito (AAAA-MM-DD), para la fecha de la aprobación. */
    public static function mediodiaUtc(string $dia): string
    {
        return self::interpretar($dia)->setTime(12, 0)->toIso8601ZuluString();
    }

    private static function interpretar(string $dia): CarbonImmutable
    {
        $fecha = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dia) === 1
            ? CarbonImmutable::createFromFormat('!Y-m-d', $dia, 'UTC')
            : false;

        if (! $fecha instanceof CarbonImmutable || $fecha->format('Y-m-d') !== $dia) {
            throw new InvalidArgumentException("«{$dia}» no es un día válido con el formato AAAA-MM-DD.");
        }

        return $fecha;
    }
}
