<?php

namespace App\Models\Enums;

/**
 * Cómo se cumple un entregable de fase (spec 003, research D-04): automático, lo marca la spec dueña
 * con EntregablesDeFase::completar(); manual, lo marca el gerente con un comentario.
 */
enum ModoCumplimiento: string
{
    case Automatico = 'automatico';
    case Manual = 'manual';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Automatico => 'Automático',
            self::Manual => 'Manual',
        };
    }
}
