<?php

namespace App\Policies\Cmi;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Metas, umbrales y catálogos de valores: solo el Superadmin (spec 010, FR-007, FR-008). Es la Policy de IndicadorKpi y de Catalogo. */
class ConfiguracionCmiPolicy
{
    public const MENSAJE = 'Solo el Superadmin puede configurar los indicadores y los catálogos.';

    public function viewAny(User $usuario): Response
    {
        return $this->soloSuperadmin($usuario);
    }

    /** El Gate pasa también el registro; no hace falta: la regla es la misma para todos. */
    public function update(User $usuario): Response
    {
        return $this->soloSuperadmin($usuario);
    }

    private function soloSuperadmin(User $usuario): Response
    {
        return $usuario->esSuperadmin() ? Response::allow() : Response::deny(self::MENSAJE);
    }
}
