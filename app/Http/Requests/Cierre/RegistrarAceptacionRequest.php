<?php

namespace App\Http\Requests\Cierre;

use App\Http\Requests\Planificacion\SolicitudPlanificacion;
use App\Support\Fechas;

/**
 * Aceptación formal de los entregables por el cliente (spec 009, FR-005; contracts/rutas-http.md → Formularios).
 * Solo la envía el gerente asignado (`proyecto.gestionar`, en la base de la 006; research D-09).
 */
class RegistrarAceptacionRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'aceptado_por' => ['required', 'string', 'max:150'],
            'rol' => ['required', 'string', 'max:150'],
            // "Hoy" es el de la zona de presentación: a las 22:00 en Guayaquil ya es mañana en UTC (research D-12).
            'fecha' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:'.Fechas::ahora()->toDateString()],
            'comentario' => ['required', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'aceptado_por' => 'quién acepta',
            'rol' => 'rol de quien acepta',
            'fecha' => 'fecha de la aceptación',
            'comentario' => 'comentario',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'fecha.date_format' => 'La fecha de la aceptación debe tener el formato AAAA-MM-DD.',
            'fecha.before_or_equal' => 'La fecha de la aceptación no puede ser posterior a hoy.',
        ];
    }

    /** @return array{aceptado_por: string, rol: string, fecha: string, comentario: string} */
    public function datos(): array
    {
        return [
            'aceptado_por' => trim((string) $this->validated('aceptado_por')),
            'rol' => trim((string) $this->validated('rol')),
            'fecha' => (string) $this->validated('fecha'),
            'comentario' => trim((string) $this->validated('comentario')),
        ];
    }
}
