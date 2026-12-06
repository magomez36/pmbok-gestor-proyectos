<?php

namespace App\Models\Enums;

/** Unidad de un indicador (data-model.md → indicadores_kpi.unidad). */
enum UnidadIndicador: string
{
    case Indice = 'indice';
    case Porcentaje = 'porcentaje';
    case Cantidad = 'cantidad';
    case Puntuacion = 'puntuacion';
    case Horas = 'horas';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Indice => 'Índice',
            self::Porcentaje => 'Porcentaje',
            self::Cantidad => 'Cantidad',
            self::Puntuacion => 'Puntuación (1 a 5)',
            self::Horas => 'Horas por miembro',
        };
    }
}
