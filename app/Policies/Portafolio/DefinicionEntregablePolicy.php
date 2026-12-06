<?php

namespace App\Policies\Portafolio;

use App\Models\DefinicionEntregable;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Configuración de los entregables de cada fase: solo el Superadmin (spec 003, FR-014). No hay
 * habilidad de borrado: las definiciones se desactivan.
 */
class DefinicionEntregablePolicy
{
    public const MENSAJE = 'Solo el Superadmin puede configurar los entregables de las fases.';

    public function viewAny(User $usuario): Response
    {
        return $this->soloSuperadmin($usuario);
    }

    public function create(User $usuario): Response
    {
        return $this->soloSuperadmin($usuario);
    }

    public function update(User $usuario, DefinicionEntregable $definicion): Response
    {
        return $this->soloSuperadmin($usuario);
    }

    private function soloSuperadmin(User $usuario): Response
    {
        return $usuario->esSuperadmin() ? Response::allow() : Response::deny(self::MENSAJE);
    }
}
