<?php

namespace App\Http\Requests\Portafolio;

use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Filtros del portafolio (spec 003, FR-005; contracts/rutas-http.md → "Portafolio"). */
class FiltrarProyectosRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('viewAny', Proyecto::class);

        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:100'],
            'fase' => ['nullable', Rule::enum(Fase::class)],
            'estado' => ['nullable', Rule::enum(EstadoProyecto::class)],
            'gerente' => ['nullable', 'string', 'regex:/^[0-9a-f]{24}$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'fase.enum' => 'Elige una fase de la lista.',
            'estado.enum' => 'Elige un estado de la lista.',
            'gerente.regex' => 'Elige un gerente de la lista.',
            'gerente.string' => 'Elige un gerente de la lista.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['buscar' => 'búsqueda'];
    }

    /** @return array{buscar?: string|null, fase?: string|null, estado?: string|null, gerente?: string|null} */
    public function filtros(): array
    {
        /** @var array{buscar?: string|null, fase?: string|null, estado?: string|null, gerente?: string|null} $filtros */
        $filtros = array_filter($this->safe()->only(['buscar', 'fase', 'estado', 'gerente']), fn ($valor) => filled($valor));

        return $filtros;
    }
}
