<?php

namespace App\Http\Requests\Planificacion;

use App\Models\Enums\EstrategiaRiesgo;
use Illuminate\Validation\Rule;

/**
 * Riesgo del registro (spec 006, FR-020; data-model.md → Riesgo.descripcion, .probabilidad, .impacto, .estrategia,
 * .plan_respuesta, .disparadores). El tipo del catálogo y el responsable del equipo los comprueba RiesgosService.
 */
class GuardarRiesgoRequest extends SolicitudPlanificacion
{
    public const ESCALA = ['1', '2', '3', '4', '5'];

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'descripcion' => ['required', 'string', 'max:1000'],
            'tipo' => ['required', 'string', 'max:40'],
            'probabilidad' => ['required', 'in:'.implode(',', self::ESCALA)],
            'impacto' => ['required', 'in:'.implode(',', self::ESCALA)],
            'estrategia' => ['required', Rule::enum(EstrategiaRiesgo::class)],
            'plan_respuesta' => ['required', 'string', 'max:2000'],
            'responsable_miembro_id' => ['required', 'string', 'max:40'],
            'disparadores' => ['nullable', 'string', $this->reglaLista('disparadores', 'disparador', 10)],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'descripcion' => 'descripción',
            'tipo' => 'tipo de riesgo',
            'probabilidad' => 'probabilidad',
            'impacto' => 'impacto',
            'estrategia' => 'estrategia de respuesta',
            'plan_respuesta' => 'plan de respuesta',
            'responsable_miembro_id' => 'responsable',
            'disparadores' => 'disparadores',
        ];
    }

    /**
     * @return array{descripcion: string, tipo: string, probabilidad: int, impacto: int, estrategia: EstrategiaRiesgo, plan_respuesta: string, responsable_miembro_id: string, disparadores: list<string>}
     */
    public function datosValidados(): array
    {
        return [
            'descripcion' => trim((string) $this->validated('descripcion')),
            'tipo' => (string) $this->validated('tipo'),
            'probabilidad' => (int) $this->validated('probabilidad'),
            'impacto' => (int) $this->validated('impacto'),
            'estrategia' => EstrategiaRiesgo::from((string) $this->validated('estrategia')),
            'plan_respuesta' => trim((string) $this->validated('plan_respuesta')),
            'responsable_miembro_id' => (string) $this->validated('responsable_miembro_id'),
            'disparadores' => $this->lineas('disparadores'),
        ];
    }
}
