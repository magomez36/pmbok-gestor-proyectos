<?php

namespace App\Http\Requests\Inicio;

use App\Models\Proyecto;
use App\Support\Fechas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Aprobación del acta por el sponsor (spec 004, FR-005; research D-01, D-11; data-model.md →
 * ActaConstitucion.aprobacion: aprobada_en y comentario). Quién aprobó y su rol no se piden: son el
 * sponsor del acta.
 */
class AprobarActaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $proyecto = $this->route('proyecto');
        assert($proyecto instanceof Proyecto);
        Gate::authorize('proyecto.gestionar', $proyecto);

        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            // "Hoy" es el de la zona de presentación: a las 22:00 en Guayaquil ya es mañana en UTC.
            'fecha_aprobacion' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Fechas::ahora()->toDateString()],
            'comentario' => ['required', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'fecha_aprobacion.date_format' => 'La fecha de la aprobación debe tener el formato AAAA-MM-DD.',
            'fecha_aprobacion.before_or_equal' => 'La fecha de la aprobación no puede ser posterior a hoy.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['fecha_aprobacion' => 'fecha de la aprobación', 'comentario' => 'comentario'];
    }

    /** Día de la aprobación, AAAA-MM-DD, tal como lo escribió el gerente. */
    public function fechaAprobacion(): string
    {
        return (string) $this->validated('fecha_aprobacion');
    }

    public function comentario(): string
    {
        return (string) $this->validated('comentario');
    }
}
