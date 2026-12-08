<?php

namespace App\Http\Requests\Planificacion;

use App\Models\Enums\RolRaci;
use Closure;

/**
 * Roles RACI de una fila (spec 006, FR-018; data-model.md → AsignacionRaci.rol): `roles[{miembro_id}]` = R, A, C, I o
 * vacío (sin rol). Que los miembros sean del proyecto y haya un solo Aprobador lo comprueba RaciService.
 */
class GuardarRaciRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        // Un solo error del grupo: los controles con corchetes no muestran su error en línea (research D-15).
        return [
            'roles' => ['nullable', 'array', function (string $atributo, mixed $valor, Closure $fallo) {
                foreach ((array) $valor as $rol) {
                    if ($rol !== null && $rol !== '' && RolRaci::tryFrom((string) $rol) === null) {
                        $fallo('Cada rol debe ser R, A, C, I o ninguno.');

                        return;
                    }
                }
            }],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['roles' => 'roles'];
    }

    /** @return array<string, RolRaci|null> */
    public function datosValidados(): array
    {
        $roles = [];
        foreach ((array) ($this->validated('roles') ?? []) as $miembroId => $rol) {
            $roles[(string) $miembroId] = is_string($rol) && $rol !== '' ? RolRaci::from($rol) : null;
        }

        return $roles;
    }
}
