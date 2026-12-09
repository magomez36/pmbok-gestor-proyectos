<?php

namespace App\Http\Requests\Cierre;

use App\Http\Requests\Planificacion\SolicitudPlanificacion;
use App\Models\PlanProyecto;
use App\Services\Cierre\InformeService;
use Illuminate\Validation\Rule;

/**
 * Informe final (spec 009, FR-007; data-model.md → InformeCierre.resumen y .conclusiones; contracts/rutas-http.md →
 * Formularios). Los criterios cumplidos son índices de los criterios de calidad del plan del proyecto.
 */
class GuardarInformeRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $criterios = PlanProyecto::query()->where('proyecto_id', $this->proyecto()->id)->value('criterios_calidad') ?? [];
        $reglas = [
            'resumen' => ['required', 'string', 'max:2000'],
            'conclusiones' => ['required', 'string', 'max:2000'],
            'criterios_cumplidos' => ['nullable', 'array'],
            'criterios_cumplidos.*' => ['integer', Rule::in(array_keys(array_values($criterios)))],
        ];

        foreach (InformeService::DIMENSIONES as $dimension) {
            $reglas['comentario_'.$dimension] = ['nullable', 'string', 'max:1000'];
        }

        return $reglas;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'resumen' => 'resumen',
            'conclusiones' => 'conclusiones',
            'comentario_alcance' => 'comentario del alcance',
            'comentario_cronograma' => 'comentario del cronograma',
            'comentario_costo' => 'comentario del costo',
            'comentario_calidad' => 'comentario de la calidad',
            'criterios_cumplidos.*' => 'criterio de calidad',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['criterios_cumplidos.*.in' => 'Elige solo criterios de calidad del plan del proyecto.'];
    }

    /** @return array{resumen: string, conclusiones: string, comentarios: array<string, string|null>, cumplidos: list<int>} */
    public function datos(): array
    {
        $comentarios = [];
        foreach (InformeService::DIMENSIONES as $dimension) {
            $comentarios[$dimension] = $this->textoOpcional('comentario_'.$dimension);
        }
        $cumplidos = array_map('intval', (array) $this->validated('criterios_cumplidos', []));
        sort($cumplidos);

        return [
            'resumen' => trim((string) $this->validated('resumen')),
            'conclusiones' => trim((string) $this->validated('conclusiones')),
            'comentarios' => $comentarios,
            'cumplidos' => array_values(array_unique($cumplidos)),
        ];
    }
}
