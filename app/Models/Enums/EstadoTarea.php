<?php

namespace App\Models\Enums;

/** Columna del tablero de tareas (data-model.md → tareas.estado). */
enum EstadoTarea: string
{
    case PorHacer = 'por_hacer';
    case EnProgreso = 'en_progreso';
    case EnRevision = 'en_revision';
    case Hecha = 'hecha';

    public function etiqueta(): string
    {
        return match ($this) {
            self::PorHacer => 'Por hacer',
            self::EnProgreso => 'En progreso',
            self::EnRevision => 'En revisión',
            self::Hecha => 'Hecha',
        };
    }
}
