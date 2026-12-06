<?php

namespace App\Models\Enums;

/**
 * Fases del ciclo de vida de un proyecto, en orden (spec 003, FR-011; contracts/motor-fases.md).
 * El orden es el de los casos: no se puede saltar ninguna.
 */
enum Fase: string
{
    case Inicio = 'inicio';
    case Planificacion = 'planificacion';
    case Ejecucion = 'ejecucion';
    case SeguimientoControl = 'seguimiento_control';
    case Cierre = 'cierre';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Inicio => 'Inicio',
            self::Planificacion => 'Planificación',
            self::Ejecucion => 'Ejecución',
            self::SeguimientoControl => 'Seguimiento y control',
            self::Cierre => 'Cierre',
        };
    }

    /** Posición en el ciclo de vida, de 1 a 5. */
    public function numero(): int
    {
        return array_search($this, self::cases(), true) + 1;
    }

    public function siguiente(): ?self
    {
        return self::cases()[$this->numero()] ?? null;
    }

    public function anterior(): ?self
    {
        return self::cases()[$this->numero() - 2] ?? null;
    }

    /** @return list<self> */
    public static function enOrden(): array
    {
        return self::cases();
    }
}
