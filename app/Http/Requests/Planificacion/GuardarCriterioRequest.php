<?php

namespace App\Http\Requests\Planificacion;

/**
 * Criterio de calidad o de aceptación (spec 006, FR-024; data-model.md → PlanProyecto.criterios_calidad,
 * PlanProyecto.criterios_aceptacion). El tipo viene de la ruta; `original` es la descripción que tenía el criterio al
 * abrir el formulario, para no cambiar otro si la lista cambió mientras tanto (research D-20).
 */
class GuardarCriterioRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $calidad = $this->route('tipo') === 'calidad';

        return [
            'descripcion' => ['required', 'string', 'max:500'],
            'metrica' => $calidad ? ['required', 'string', 'max:500'] : ['prohibited'],
            'objetivo' => $calidad ? ['required', 'string', 'max:500'] : ['prohibited'],
            'original' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['descripcion' => 'descripción', 'metrica' => 'métrica', 'objetivo' => 'objetivo'];
    }

    /** @return array<string, string> */
    public function datosValidados(): array
    {
        $criterio = ['descripcion' => trim((string) $this->validated('descripcion'))];

        if ($this->route('tipo') === 'calidad') {
            $criterio['metrica'] = trim((string) $this->validated('metrica'));
            $criterio['objetivo'] = trim((string) $this->validated('objetivo'));
        }

        return $criterio;
    }

    public function original(): string
    {
        return (string) $this->validated('original');
    }
}
