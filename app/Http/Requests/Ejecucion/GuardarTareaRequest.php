<?php

namespace App\Http\Requests\Ejecucion;

use App\Http\Requests\Planificacion\SolicitudPlanificacion;
use App\Models\Enums\EstadoTarea;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;

/**
 * Tarea del tablero (spec 007, FR-004; data-model.md → Tarea.titulo, .descripcion, .porcentaje_avance, .estado,
 * .inicio_planificado, .fin_planificado). Que la actividad, el elemento y el responsable sean del proyecto lo comprueba
 * TareasService. Autoriza `proyecto.gestionar` (SolicitudPlanificacion, research D-13).
 */
class GuardarTareaRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'actividad_id' => ['nullable', 'string', 'max:40'],
            'elemento_alcance_id' => ['nullable', 'string', 'max:40'],
            'responsable_miembro_id' => ['nullable', 'string', 'max:40'],
            'inicio_planificado' => ['nullable', 'date_format:Y-m-d'],
            'fin_planificado' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:inicio_planificado'],
            'porcentaje_avance' => ['required', 'integer', 'min:0', 'max:100'],
            'estado' => ['required', Rule::enum(EstadoTarea::class)],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'titulo' => 'título',
            'descripcion' => 'descripción',
            'actividad_id' => 'actividad',
            'elemento_alcance_id' => 'elemento del alcance',
            'responsable_miembro_id' => 'responsable',
            'inicio_planificado' => 'inicio planificado',
            'fin_planificado' => 'fin planificado',
            'porcentaje_avance' => 'avance',
            'estado' => 'estado',
        ];
    }

    /** @return array{titulo: string, descripcion: string|null, actividad_id: string|null, elemento_alcance_id: string|null, responsable_miembro_id: string|null, inicio_planificado: CarbonImmutable|null, fin_planificado: CarbonImmutable|null, porcentaje_avance: int, estado: EstadoTarea} */
    public function datosValidados(): array
    {
        return [
            'titulo' => trim((string) $this->validated('titulo')),
            'descripcion' => $this->textoOpcional('descripcion'),
            'actividad_id' => $this->textoOpcional('actividad_id'),
            'elemento_alcance_id' => $this->textoOpcional('elemento_alcance_id'),
            'responsable_miembro_id' => $this->textoOpcional('responsable_miembro_id'),
            'inicio_planificado' => $this->dia('inicio_planificado'),
            'fin_planificado' => $this->dia('fin_planificado'),
            'porcentaje_avance' => (int) $this->validated('porcentaje_avance'),
            'estado' => EstadoTarea::from((string) $this->validated('estado')),
        ];
    }
}
