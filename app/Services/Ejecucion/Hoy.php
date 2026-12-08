<?php

namespace App\Services\Ejecucion;

use App\Services\Inicio\FechasInicio;
use App\Support\Fechas;
use Carbon\CarbonImmutable;

/**
 * El día de hoy de la persona (zona de presentación), como día del calendario a medianoche UTC, que es como guardan
 * los días los contratos de la 003 (spec 007, research D-10). A las 22:00 de Ecuador ya es mañana en UTC.
 */
final class Hoy
{
    public static function texto(): string
    {
        return Fechas::ahora()->toDateString();
    }

    public static function dia(): CarbonImmutable
    {
        return FechasInicio::diaDelCalendario(self::texto());
    }
}
