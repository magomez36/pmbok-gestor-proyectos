<?php

namespace App\Models\Enums;

/** Estado de un incidente (data-model.md → incidentes.estado). */
enum EstadoIncidente: string
{
    case Abierto = 'abierto';
    case EnProceso = 'en_proceso';
    case Resuelto = 'resuelto';
    case Cerrado = 'cerrado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Abierto => 'Abierto',
            self::EnProceso => 'En proceso',
            self::Resuelto => 'Resuelto',
            self::Cerrado => 'Cerrado',
        };
    }
}
