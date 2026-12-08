<?php

namespace App\Http\Requests\Ejecucion;

use App\Http\Requests\Planificacion\SolicitudPlanificacion;
use App\Models\Enums\EstadoIncidente;
use Illuminate\Validation\Rule;

/**
 * Cambio de estado de un incidente (spec 007, FR-016; data-model.md → Incidente.estado, .resolucion). Las transiciones
 * permitidas y la resolución obligatoria al resolver las comprueba IncidentesService.
 */
class CambiarEstadoIncidenteRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::enum(EstadoIncidente::class)],
            'resolucion' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['estado' => 'nuevo estado', 'resolucion' => 'resolución'];
    }

    public function estado(): EstadoIncidente
    {
        return EstadoIncidente::from((string) $this->validated('estado'));
    }

    public function resolucion(): ?string
    {
        return $this->textoOpcional('resolucion');
    }
}
