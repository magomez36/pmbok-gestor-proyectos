<?php

namespace App\Models\Enums;

/** Tipo de elemento de la EDT/WBS o del backlog (data-model.md → elementos_alcance.tipo). */
enum TipoElementoAlcance: string
{
    case Entregable = 'entregable';
    case PaqueteTrabajo = 'paquete_trabajo';
    case Epica = 'epica';
    case Historia = 'historia';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Entregable => 'Entregable',
            self::PaqueteTrabajo => 'Paquete de trabajo',
            self::Epica => 'Épica',
            self::Historia => 'Historia de usuario',
        };
    }
}
