<?php

namespace App\Services\Planificacion;

use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\Enums\TipoElementoAlcance;

/**
 * Reglas del árbol del alcance (EDT/WBS o backlog), sin base de datos (spec 006, FR-008, FR-009; research D-12).
 */
final class ArbolAlcance
{
    /** @return list<TipoElementoAlcance> */
    public static function tiposPermitidos(EnfoqueDesarrollo $enfoque): array
    {
        return match ($enfoque) {
            EnfoqueDesarrollo::Predictivo => [TipoElementoAlcance::Entregable, TipoElementoAlcance::PaqueteTrabajo],
            EnfoqueDesarrollo::Agil => [TipoElementoAlcance::Epica, TipoElementoAlcance::Historia],
            EnfoqueDesarrollo::Hibrido => TipoElementoAlcance::cases(),
        };
    }
}
