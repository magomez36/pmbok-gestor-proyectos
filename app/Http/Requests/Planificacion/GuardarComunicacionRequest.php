<?php

namespace App\Http\Requests\Planificacion;

/**
 * Comunicación del plan (spec 006, FR-023; data-model.md → Comunicacion.informacion, .interesado_ids, .metodo,
 * .frecuencia, .formato). Que la audiencia y el responsable sean del proyecto lo comprueba ComunicacionesService.
 */
class GuardarComunicacionRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'informacion' => ['required', 'string', 'max:500'],
            'interesado_ids' => ['required', 'array', 'min:1'],
            'interesado_ids.*' => ['string', 'max:40'],
            'metodo' => ['required', 'string', 'max:150'],
            'frecuencia' => ['required', 'string', 'max:150'],
            'formato' => ['required', 'string', 'max:150'],
            'responsable_miembro_id' => ['nullable', 'string', 'max:40'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'informacion' => 'información que se comunica',
            'interesado_ids' => 'audiencia',
            'metodo' => 'método',
            'frecuencia' => 'frecuencia',
            'formato' => 'formato',
            'responsable_miembro_id' => 'responsable',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['interesado_ids.required' => 'Elige al menos un interesado de la audiencia.', 'interesado_ids.min' => 'Elige al menos un interesado de la audiencia.'];
    }

    /**
     * @return array{informacion: string, interesado_ids: list<string>, metodo: string, frecuencia: string, formato: string, responsable_miembro_id: string|null}
     */
    public function datosValidados(): array
    {
        return [
            'informacion' => trim((string) $this->validated('informacion')),
            'interesado_ids' => array_values(array_map('strval', (array) $this->validated('interesado_ids'))),
            'metodo' => trim((string) $this->validated('metodo')),
            'frecuencia' => trim((string) $this->validated('frecuencia')),
            'formato' => trim((string) $this->validated('formato')),
            'responsable_miembro_id' => $this->textoOpcional('responsable_miembro_id'),
        ];
    }
}
