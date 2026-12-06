<?php

namespace App\Models\Enums;

/** Tipo de línea base (data-model.md → lineas_base.tipo). */
enum TipoLineaBase: string
{
    case Alcance = 'alcance';
    case Cronograma = 'cronograma';
    case Costo = 'costo';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Alcance => 'Alcance',
            self::Cronograma => 'Cronograma',
            self::Costo => 'Costo',
        };
    }
}
