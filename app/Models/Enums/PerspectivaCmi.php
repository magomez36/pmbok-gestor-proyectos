<?php

namespace App\Models\Enums;

/** Perspectivas del cuadro de mando integral (prompt.md §4; data-model.md → indicadores_kpi.perspectiva). */
enum PerspectivaCmi: string
{
    case Financiera = 'financiera';
    case Cliente = 'cliente';
    case Procesos = 'procesos';
    case Aprendizaje = 'aprendizaje';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Financiera => 'Financiera',
            self::Cliente => 'Cliente e interesados',
            self::Procesos => 'Procesos internos',
            self::Aprendizaje => 'Aprendizaje y crecimiento',
        };
    }
}
