<?php

namespace App\Services\Control;

use App\Support\Fechas;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Día del calendario listo para `x-ui.fecha` (spec 008). Los días se guardan a medianoche UTC y, sin este ajuste, en
 * Ecuador se verían un día antes.
 */
final class DiaVisible
{
    public static function de(DateTimeInterface|string $dia): CarbonImmutable
    {
        return CarbonImmutable::parse($dia instanceof DateTimeInterface ? $dia->format('Y-m-d') : $dia, Fechas::zona());
    }
}
