<?php

namespace App\Http\Requests\Control;

use App\Models\Enums\EstadoRiesgo;
use Illuminate\Validation\Rule;

/** Seguimiento de un riesgo (spec 008, FR-012). */
class SeguimientoRiesgoRequest extends GestionControlRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return ['estado' => ['required', Rule::enum(EstadoRiesgo::class)], 'nota' => ['required', 'string', 'max:1000']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['estado.required' => 'Elige el estado del riesgo.', 'estado.enum' => 'Elige el estado del riesgo.'];
    }

    public function estado(): EstadoRiesgo
    {
        return EstadoRiesgo::from((string) $this->validated('estado'));
    }

    public function nota(): string
    {
        return (string) $this->validated('nota');
    }
}
