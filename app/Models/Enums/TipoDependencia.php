<?php

namespace App\Models\Enums;

/** Tipo de dependencia entre actividades (data-model.md → actividades.dependencias[].tipo). */
enum TipoDependencia: string
{
    case FinInicio = 'fs';
    case InicioInicio = 'ss';
    case FinFin = 'ff';
    case InicioFin = 'sf';

    public function etiqueta(): string
    {
        return match ($this) {
            self::FinInicio => 'Fin a inicio',
            self::InicioInicio => 'Inicio a inicio',
            self::FinFin => 'Fin a fin',
            self::InicioFin => 'Inicio a fin',
        };
    }
}
