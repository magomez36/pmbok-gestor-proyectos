<?php

namespace App\Http\Requests\Control;

/**
 * Aprobación de una solicitud de cambio (spec 008, FR-008, FR-009). Aquí se comprueba la forma de los datos; que el cambio
 * se pueda aplicar a la planificación lo comprueba AplicacionCambio, con el error en el mismo campo.
 */
class AprobarCambioRequest extends GestionControlRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'comentario' => ['required', 'string', 'max:1000'],
            'elemento_id' => ['nullable', 'string', 'max:50'],
            'elemento_nombre' => ['nullable', 'string', 'max:150'],
            'actividades' => ['nullable', 'array'],
            'actividades.*' => ['string', 'max:50'],
            'actividad_costo_id' => ['nullable', 'string', 'max:50'],
            'categoria' => ['nullable', 'string', 'max:50'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['comentario' => 'comentario', 'elemento_nombre' => 'nombre del elemento'];
    }

    /** @return array{comentario: string, elemento_id: string|null, elemento_nombre: string|null, actividades: list<string>, actividad_costo_id: string|null, categoria: string|null} */
    public function datos(): array
    {
        return [
            'comentario' => (string) $this->validated('comentario'),
            'elemento_id' => $this->texto('elemento_id'),
            'elemento_nombre' => $this->texto('elemento_nombre'),
            'actividades' => array_values(array_unique(array_map('strval', (array) $this->validated('actividades')))),
            'actividad_costo_id' => $this->texto('actividad_costo_id'),
            'categoria' => $this->texto('categoria'),
        ];
    }
}
