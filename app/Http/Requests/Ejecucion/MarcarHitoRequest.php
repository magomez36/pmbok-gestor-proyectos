<?php

namespace App\Http\Requests\Ejecucion;

use App\Http\Requests\Planificacion\SolicitudPlanificacion;
use Carbon\CarbonImmutable;

/**
 * Cumplimiento de un hito (spec 007, FR-009; data-model.md → Actividad.hito_cumplido_en). Que la fecha no sea posterior
 * a hoy lo comprueba AvanceActividades.
 */
class MarcarHitoRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'cumplido' => ['required', 'in:si,no'],
            'fecha' => ['nullable', 'required_if:cumplido,si', 'date_format:Y-m-d'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['cumplido' => 'cumplimiento', 'fecha' => 'fecha de cumplimiento'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['fecha.required_if' => 'Escribe la fecha en que se cumplió el hito.'];
    }

    /** La fecha de cumplimiento o null si el hito sigue pendiente. */
    public function fecha(): ?CarbonImmutable
    {
        return $this->validated('cumplido') === 'si' ? $this->dia('fecha') : null;
    }
}
