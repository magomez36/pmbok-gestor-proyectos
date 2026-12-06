<?php

namespace App\Services\Acceso\Proyectos;

use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Regla única de acceso por proyecto (spec 002, FR-019 a FR-023; research D-01, D-15).
 *
 * - Superadmin activo: ve y administra cualquier proyecto; el contenido es de solo lectura (403).
 * - Gerente activo: ve y gestiona solo los proyectos que tiene asignados; no los administra (403).
 * - Cualquier otro caso (proyecto ajeno, sin gerente o cuenta desactivada): 404, sin revelar que existe.
 */
class AccesoProyectos
{
    public const MENSAJE_SOLO_LECTURA = 'Como Superadmin tienes acceso de solo lectura al contenido de los proyectos.';

    public const MENSAJE_SOLO_SUPERADMIN = 'Solo el Superadmin puede cambiar los datos generales o el gerente de un proyecto.';

    public function ver(User $usuario, AsignadoAGerente $recurso): Response
    {
        return $usuario->esSuperadmin() || $this->esSuGerente($usuario, $recurso)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function gestionar(User $usuario, AsignadoAGerente $recurso): Response
    {
        return match (true) {
            $usuario->esSuperadmin() => Response::deny(self::MENSAJE_SOLO_LECTURA),
            $this->esSuGerente($usuario, $recurso) => Response::allow(),
            default => Response::denyAsNotFound(),
        };
    }

    public function administrar(User $usuario, AsignadoAGerente $recurso): Response
    {
        return match (true) {
            $usuario->esSuperadmin() => Response::allow(),
            $this->esSuGerente($usuario, $recurso) => Response::deny(self::MENSAJE_SOLO_SUPERADMIN),
            default => Response::denyAsNotFound(),
        };
    }

    /**
     * Limita un listado a lo que el usuario puede ver: el Superadmin, todo; un gerente, solo lo suyo; otro, nada.
     *
     * @template TModelo of Model
     *
     * @param  Builder<TModelo>  $consulta
     * @return Builder<TModelo>
     */
    public function limitarConsulta(Builder $consulta, User $usuario, string $campoGerente = 'gerente_id'): Builder
    {
        return match (true) {
            $usuario->esSuperadmin() => $consulta,
            $usuario->esGerente() => $consulta->where($campoGerente, (string) $usuario->getKey()),
            // Ningún documento tiene la clave vacía: la consulta no devuelve nada.
            default => $consulta->whereNull($consulta->getModel()->getKeyName()),
        };
    }

    private function esSuGerente(User $usuario, AsignadoAGerente $recurso): bool
    {
        $gerenteId = $recurso->gerenteAsignadoId();

        return $usuario->esGerente() && $gerenteId !== null && $gerenteId === (string) $usuario->getKey();
    }
}
