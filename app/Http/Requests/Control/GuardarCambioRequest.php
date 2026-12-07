<?php

namespace App\Http\Requests\Control;

/** Alta y edición de una solicitud de cambio (spec 008, FR-006). */
class GuardarCambioRequest extends GestionControlRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:150'],
            'descripcion' => ['required', 'string', 'max:2000'],
            'justificacion' => ['required', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['titulo' => 'título', 'descripcion' => 'descripción', 'justificacion' => 'justificación'];
    }

    /** @return array{titulo: string, descripcion: string, justificacion: string} */
    public function datos(): array
    {
        return ['titulo' => (string) $this->validated('titulo'), 'descripcion' => (string) $this->validated('descripcion'), 'justificacion' => (string) $this->validated('justificacion')];
    }
}
