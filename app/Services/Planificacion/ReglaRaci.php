<?php

namespace App\Services\Planificacion;

use App\Models\Enums\RolRaci;

/**
 * Regla de una fila de la matriz RACI (spec 006, FR-018; research D-02): exactamente un Aprobador y al menos
 * un Responsable. Sin base de datos: la usan la sincronización de entregables y la pantalla de la matriz.
 */
final class ReglaRaci
{
    /**
     * Qué le falta a la fila, o null si está completa.
     *
     * @param  iterable<RolRaci>  $roles  los roles asignados en la fila
     */
    public static function faltante(iterable $roles): ?string
    {
        $aprobadores = 0;
        $responsables = 0;

        foreach ($roles as $rol) {
            $aprobadores += $rol === RolRaci::Aprobador ? 1 : 0;
            $responsables += $rol === RolRaci::Responsable ? 1 : 0;
        }

        return match (true) {
            $aprobadores === 0 && $responsables === 0 => 'falta el Aprobador y un Responsable',
            $aprobadores === 0 => 'falta el Aprobador',
            $aprobadores > 1 => 'hay más de un Aprobador',
            $responsables === 0 => 'falta un Responsable',
            default => null,
        };
    }
}
