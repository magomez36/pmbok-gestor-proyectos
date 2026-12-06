<?php

namespace App\Models\Enums;

/** Si un valor mayor o menor del indicador es mejor (data-model.md → indicadores_kpi.sentido). */
enum SentidoIndicador: string
{
    case MayorEsMejor = 'mayor_es_mejor';
    case MenorEsMejor = 'menor_es_mejor';

    public function etiqueta(): string
    {
        return match ($this) {
            self::MayorEsMejor => 'Mayor es mejor',
            self::MenorEsMejor => 'Menor es mejor',
        };
    }
}
