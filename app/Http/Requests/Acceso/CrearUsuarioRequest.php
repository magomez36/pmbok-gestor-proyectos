<?php

namespace App\Http\Requests\Acceso;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Alta de usuario (spec 002, FR-014; data-model.md → users.name, users.email, users.rol). */
class CrearUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:254', Rule::unique(User::class, 'email')],
            'rol' => ['required', Rule::enum(Rol::class)],
        ];
    }

    /** El correo se compara normalizado: la unicidad no distingue mayúsculas (FR-014). */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => User::normalizarCorreo($this->input('email'))]);
        }

        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }

    /**
     * @return array{name: string, email: string, rol: string}
     */
    public function datos(): array
    {
        /** @var array{name: string, email: string, rol: string} $datos */
        $datos = $this->safe()->only(['name', 'email', 'rol']);

        return $datos;
    }
}
