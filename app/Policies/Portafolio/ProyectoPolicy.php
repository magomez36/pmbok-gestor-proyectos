<?php

namespace App\Policies\Portafolio;

use App\Models\Proyecto;
use App\Models\User;
use App\Policies\Acceso\PoliticaDeProyecto;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Illuminate\Auth\Access\Response;

/**
 * Autorización sobre el modelo Proyecto (spec 003, research D-14; prompt.md §2), sobre la regla de
 * acceso de la 002:
 *
 * - El Superadmin ve todos los proyectos y solo administra los datos generales y el gerente (crear, editar, pausar).
 * - El gerente asignado gestiona su proyecto: cambia de fase y marca entregables.
 * - Un gerente ajeno recibe 404.
 */
class ProyectoPolicy extends PoliticaDeProyecto
{
    public const MENSAJE_CERRADO = 'El proyecto está cerrado: ya no admite cambios.';

    public function viewAny(User $usuario): bool
    {
        return $usuario->esSuperadmin() || $usuario->esGerente();
    }

    public function create(User $usuario): bool
    {
        return $usuario->esSuperadmin();
    }

    public function administrar(User $usuario, AsignadoAGerente $proyecto): Response
    {
        $respuesta = parent::administrar($usuario, $proyecto);

        if ($respuesta->allowed() && $proyecto instanceof Proyecto && $proyecto->estaCerrado()) {
            return Response::deny(self::MENSAJE_CERRADO);
        }

        return $respuesta;
    }

    /** Avanzar y retroceder de fase (FR-016 a FR-019). */
    public function cambiarFase(User $usuario, Proyecto $proyecto): Response
    {
        return $this->acceso->gestionar($usuario, $proyecto);
    }

    /** Completar y reabrir los entregables manuales (FR-015). */
    public function gestionarEntregables(User $usuario, Proyecto $proyecto): Response
    {
        return $this->acceso->gestionar($usuario, $proyecto);
    }
}
