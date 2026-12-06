<?php

namespace App\Http\Requests\Acceso;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Filtros del listado de usuarios (spec 002, contracts/rutas-http.md → "Usuarios"). */
class FiltrarUsuariosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', User::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:100'],
            'rol' => ['nullable', Rule::enum(Rol::class)],
            'estado' => ['nullable', Rule::in(['activos', 'desactivados'])],
        ];
    }

    /**
     * @return array{buscar?: string|null, rol?: string|null, estado?: string|null}
     */
    public function filtros(): array
    {
        /** @var array{buscar?: string|null, rol?: string|null, estado?: string|null} $filtros */
        $filtros = $this->safe()->only(['buscar', 'rol', 'estado']);

        return $filtros;
    }
}
