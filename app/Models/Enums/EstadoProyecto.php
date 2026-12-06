<?php

namespace App\Models\Enums;

/** Estado de un proyecto (spec 003, FR-006; research D-03). */
enum EstadoProyecto: string
{
    case EnCurso = 'en_curso';
    case EnPausa = 'en_pausa';
    case Cerrado = 'cerrado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::EnCurso => 'En curso',
            self::EnPausa => 'En pausa',
            self::Cerrado => 'Cerrado',
        };
    }
}
