<?php

namespace App\Policies\Acceso;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Gestión de usuarios: solo el Superadmin activo (spec 002, FR-013, FR-016; research D-18).
 * Las reglas que dependen del estado del sistema (último Superadmin, enlace a desactivados) las
 * comprueba GestionUsuariosService y se muestran como errores del formulario.
 */
class UsuarioPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->esSuperadmin();
    }

    public function create(User $actor): bool
    {
        return $actor->esSuperadmin();
    }

    public function update(User $actor, User $usuario): bool
    {
        return $actor->esSuperadmin();
    }

    public function cambiarRol(User $actor, User $usuario): bool
    {
        return $actor->esSuperadmin();
    }

    public function desactivar(User $actor, User $usuario): Response
    {
        return match (true) {
            ! $actor->esSuperadmin() => Response::deny(),
            $actor->is($usuario) => Response::deny('No puedes desactivar tu propia cuenta.'),
            default => Response::allow(),
        };
    }

    public function reactivar(User $actor, User $usuario): bool
    {
        return $actor->esSuperadmin();
    }

    public function reenviarEnlace(User $actor, User $usuario): bool
    {
        return $actor->esSuperadmin();
    }
}
