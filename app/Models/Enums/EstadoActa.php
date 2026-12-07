<?php

namespace App\Models\Enums;

/** Estado del acta de constitución (data-model.md → actas_constitucion.estado). */
enum EstadoActa: string
{
    case Borrador = 'borrador';
    case Aprobada = 'aprobada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::Aprobada => 'Aprobada',
        };
    }
}
