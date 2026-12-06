<?php

namespace App\Models\Enums;

/** Origen de una medición de un indicador (data-model.md → mediciones_kpi.origen). */
enum OrigenMedicion: string
{
    case Calculado = 'calculado';
    case Manual = 'manual';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Calculado => 'Calculado',
            self::Manual => 'Manual',
        };
    }
}
