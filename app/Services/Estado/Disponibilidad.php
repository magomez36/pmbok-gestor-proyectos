<?php

namespace App\Services\Estado;

/**
 * Disponibilidad de una dependencia del sistema (data-model.md, EstadoDependencia.estado).
 */
enum Disponibilidad: string
{
    case Operativa = 'operativa';
    case NoDisponible = 'no_disponible';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Operativa => 'Operativa',
            self::NoDisponible => 'No disponible',
        };
    }
}
