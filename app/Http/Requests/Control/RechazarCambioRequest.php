<?php

namespace App\Http\Requests\Control;

/** Rechazo de una solicitud de cambio (spec 008, FR-008). */
class RechazarCambioRequest extends GestionControlRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['comentario' => ['required', 'string', 'max:1000']];
    }

    public function comentario(): string
    {
        return (string) $this->validated('comentario');
    }
}
