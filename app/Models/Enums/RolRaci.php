<?php

namespace App\Models\Enums;

/** Rol de la matriz RACI (data-model.md → asignaciones_raci.rol). */
enum RolRaci: string
{
    case Responsable = 'R';
    case Aprobador = 'A';
    case Consultado = 'C';
    case Informado = 'I';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Responsable => 'Responsable',
            self::Aprobador => 'Aprobador',
            self::Consultado => 'Consultado',
            self::Informado => 'Informado',
        };
    }
}
