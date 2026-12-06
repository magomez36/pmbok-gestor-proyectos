<?php

namespace App\Models\Enums;

/** Estado de un riesgo (data-model.md → riesgos.estado). */
enum EstadoRiesgo: string
{
    case Identificado = 'identificado';
    case EnSeguimiento = 'en_seguimiento';
    case Materializado = 'materializado';
    case Cerrado = 'cerrado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Identificado => 'Identificado',
            self::EnSeguimiento => 'En seguimiento',
            self::Materializado => 'Materializado',
            self::Cerrado => 'Cerrado',
        };
    }
}
