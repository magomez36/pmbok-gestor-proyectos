<?php

namespace App\Http\Requests\Ejecucion;

use App\Http\Requests\Planificacion\SolicitudPlanificacion;
use App\Models\Enums\PrioridadIncidente;
use Illuminate\Validation\Rule;

/**
 * Incidente (spec 007, FR-015; data-model.md → Incidente.titulo, .descripcion, .prioridad, .reportado_por_cliente).
 * Que el responsable y la tarea sean del proyecto lo comprueba IncidentesService.
 */
class GuardarIncidenteRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:150'],
            'descripcion' => ['required', 'string', 'max:2000'],
            'prioridad' => ['required', Rule::enum(PrioridadIncidente::class)],
            'responsable_miembro_id' => ['required', 'string', 'max:40'],
            'tarea_id' => ['nullable', 'string', 'max:40'],
            'reportado_por_cliente' => ['required', 'in:si,no'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['titulo' => 'título', 'descripcion' => 'descripción', 'prioridad' => 'prioridad', 'responsable_miembro_id' => 'responsable',
            'tarea_id' => 'tarea afectada', 'reportado_por_cliente' => 'quién lo reportó'];
    }

    /** @return array{titulo: string, descripcion: string, prioridad: PrioridadIncidente, responsable_miembro_id: string, tarea_id: string|null, reportado_por_cliente: bool} */
    public function datosValidados(): array
    {
        return [
            'titulo' => trim((string) $this->validated('titulo')),
            'descripcion' => trim((string) $this->validated('descripcion')),
            'prioridad' => PrioridadIncidente::from((string) $this->validated('prioridad')),
            'responsable_miembro_id' => (string) $this->validated('responsable_miembro_id'),
            'tarea_id' => $this->textoOpcional('tarea_id'),
            'reportado_por_cliente' => $this->validated('reportado_por_cliente') === 'si',
        ];
    }
}
