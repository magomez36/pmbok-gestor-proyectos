<?php

namespace App\Http\Requests\Planificacion;

use App\Models\Enums\TipoElementoAlcance;
use Illuminate\Validation\Rule;

/**
 * Elemento del alcance (spec 006, FR-007; data-model.md → ElementoAlcance.tipo, .codigo, .nombre, .descripcion,
 * .orden, .estimacion_puntos, .criterios_aceptacion). Las reglas que dependen del proyecto (código único, tipo
 * según el enfoque, padre válido) las comprueba AlcanceService (research D-23).
 */
class GuardarElementoRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::enum(TipoElementoAlcance::class)],
            'codigo' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'padre_id' => ['nullable', 'string', 'max:40'],
            'orden' => ['required', 'integer', 'min:1', 'max:9999'],
            'estimacion_puntos' => ['nullable', 'integer', 'between:1,100'],
            'criterios_aceptacion' => ['nullable', 'string', $this->reglaLista('criterios de aceptación', 'criterio', 20)],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'tipo' => 'tipo',
            'codigo' => 'código',
            'nombre' => 'nombre',
            'descripcion' => 'descripción',
            'padre_id' => 'dentro de',
            'orden' => 'orden',
            'estimacion_puntos' => 'estimación en puntos',
            'criterios_aceptacion' => 'criterios de aceptación',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['codigo.regex' => 'El código solo puede tener letras, números, puntos y guiones (por ejemplo 1.2.1 o HU-07).'];
    }

    /**
     * @return array{tipo: TipoElementoAlcance, codigo: string, nombre: string, descripcion: string|null, padre_id: string|null, orden: int, estimacion_puntos: int|null, criterios_aceptacion: list<string>}
     */
    public function datosValidados(): array
    {
        $puntos = $this->validated('estimacion_puntos');

        return [
            'tipo' => TipoElementoAlcance::from((string) $this->validated('tipo')),
            'codigo' => trim((string) $this->validated('codigo')),
            'nombre' => trim((string) $this->validated('nombre')),
            'descripcion' => $this->textoOpcional('descripcion'),
            'padre_id' => $this->textoOpcional('padre_id'),
            'orden' => (int) $this->validated('orden'),
            'estimacion_puntos' => $puntos === null || $puntos === '' ? null : (int) $puntos,
            'criterios_aceptacion' => $this->lineas('criterios_aceptacion'),
        ];
    }
}
