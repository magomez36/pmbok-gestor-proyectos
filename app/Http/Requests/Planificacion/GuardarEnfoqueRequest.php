<?php

namespace App\Http\Requests\Planificacion;

use App\Models\Enums\EnfoqueDesarrollo;
use Illuminate\Validation\Rule;

/**
 * Enfoque de desarrollo (spec 006, FR-004; data-model.md → PlanProyecto.enfoque, PlanProyecto.justificacion_enfoque).
 */
class GuardarEnfoqueRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'enfoque' => ['required', Rule::enum(EnfoqueDesarrollo::class)],
            'justificacion_enfoque' => ['required', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['enfoque' => 'enfoque de desarrollo', 'justificacion_enfoque' => 'justificación del enfoque'];
    }

    /** @return array{enfoque: EnfoqueDesarrollo, justificacion_enfoque: string} */
    public function datosValidados(): array
    {
        return [
            'enfoque' => EnfoqueDesarrollo::from((string) $this->validated('enfoque')),
            'justificacion_enfoque' => trim((string) $this->validated('justificacion_enfoque')),
        ];
    }
}
