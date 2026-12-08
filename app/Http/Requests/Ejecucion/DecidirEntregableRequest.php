<?php

namespace App\Http\Requests\Ejecucion;

use App\Http\Requests\Planificacion\SolicitudPlanificacion;

/**
 * Decisión del cliente sobre un entregable presentado (spec 007, FR-019; data-model.md →
 * EntregableProducto.presentaciones). El motivo es obligatorio en un rechazo.
 */
class DecidirEntregableRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'resultado' => ['required', 'in:aceptado,rechazado'],
            'decidido_por' => ['required', 'string', 'max:150'],
            'motivo' => ['nullable', 'required_if:resultado,rechazado', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['resultado' => 'decisión del cliente', 'decidido_por' => 'quién decide', 'motivo' => 'motivo del rechazo'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['motivo.required_if' => 'Escribe el motivo del rechazo.'];
    }

    public function aceptado(): bool
    {
        return $this->validated('resultado') === 'aceptado';
    }

    public function decididoPor(): string
    {
        return trim((string) $this->validated('decidido_por'));
    }

    public function motivo(): ?string
    {
        return $this->textoOpcional('motivo');
    }
}
