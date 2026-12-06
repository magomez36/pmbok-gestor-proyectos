<?php

namespace App\Http\Requests\Portafolio;

use App\Models\Enums\EstadoProyecto;
use App\Models\Proyecto;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Edición de un proyecto por el Superadmin (spec 003, FR-003, FR-006): nombre, descripción, gerente
 * y estado (en curso o en pausa). El código no se edita: si llega, se ignora.
 */
class ActualizarProyectoRequest extends CrearProyectoRequest
{
    public function authorize(): bool
    {
        Gate::authorize('administrar', $this->proyecto());

        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->reglasComunes(),
            // El gerente actual puede mantenerse aunque se haya desactivado; uno nuevo debe estar activo.
            'gerente_id' => ['bail', 'required', 'string', $this->gerenteActivo($this->proyecto()->gerente_id)],
            'estado' => ['required', Rule::in([EstadoProyecto::EnCurso->value, EstadoProyecto::EnPausa->value])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'estado.required' => 'Elige si el proyecto está en curso o en pausa.',
            'estado.in' => 'Elige si el proyecto está en curso o en pausa.',
        ];
    }

    /**
     * @return array{nombre: string, descripcion: string|null, gerente_id: string, estado: string}
     */
    public function datosDeEdicion(): array
    {
        return [
            'nombre' => $this->string('nombre')->value(),
            'descripcion' => $this->filled('descripcion') ? $this->string('descripcion')->value() : null,
            'gerente_id' => $this->string('gerente_id')->value(),
            'estado' => $this->string('estado')->value(),
        ];
    }

    private function proyecto(): Proyecto
    {
        $proyecto = $this->route('proyecto');
        assert($proyecto instanceof Proyecto);

        return $proyecto;
    }
}
