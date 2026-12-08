<?php

namespace App\Http\Requests\Ejecucion;

use App\Http\Requests\Planificacion\SolicitudPlanificacion;
use App\Models\Enums\EstadoTarea;
use Illuminate\Validation\Rule;

/** Control "Mover a" de cada tarjeta del tablero (spec 007, FR-006; data-model.md → Tarea.estado). */
class MoverTareaRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return ['estado' => ['required', Rule::enum(EstadoTarea::class)]];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['estado' => 'columna'];
    }

    public function estado(): EstadoTarea
    {
        return EstadoTarea::from((string) $this->validated('estado'));
    }
}
