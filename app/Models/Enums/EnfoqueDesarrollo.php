<?php

namespace App\Models\Enums;

/** Enfoque de desarrollo del proyecto (data-model.md → planes_proyecto.enfoque). */
enum EnfoqueDesarrollo: string
{
    case Predictivo = 'predictivo';
    case Agil = 'agil';
    case Hibrido = 'hibrido';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Predictivo => 'Predictivo',
            self::Agil => 'Ágil',
            self::Hibrido => 'Híbrido',
        };
    }
}
