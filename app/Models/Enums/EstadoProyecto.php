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

    /** Qué supone el estado, para las opciones de la edición. */
    public function descripcion(): string
    {
        return match ($this) {
            self::EnCurso => 'Su gerente lo gestiona y puede cambiar de fase.',
            self::EnPausa => 'Detenido: no se puede avanzar ni retroceder de fase hasta reanudarlo.',
            self::Cerrado => 'Cerrado tras completar la fase de Cierre: ya no admite cambios.',
        };
    }

    /** Tipo de x-ui.insignia con el que se muestra el estado (el texto siempre lo dice). */
    public function tipoInsignia(): string
    {
        return match ($this) {
            self::EnCurso => 'exito',
            self::EnPausa => 'advertencia',
            self::Cerrado => 'neutro',
        };
    }
}
