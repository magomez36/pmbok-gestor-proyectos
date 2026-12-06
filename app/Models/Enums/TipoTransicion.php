<?php

namespace App\Models\Enums;

/** Tipo de cambio de fase del historial (spec 003, data-model.md → proyectos.transiciones[].tipo). */
enum TipoTransicion: string
{
    case Avance = 'avance';
    case Retroceso = 'retroceso';
    case Cierre = 'cierre';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Avance => 'Avance',
            self::Retroceso => 'Retroceso',
            self::Cierre => 'Cierre del proyecto',
        };
    }
}
