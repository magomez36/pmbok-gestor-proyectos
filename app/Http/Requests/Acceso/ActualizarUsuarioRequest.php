<?php

namespace App\Http\Requests\Acceso;

use App\Models\User;
use Illuminate\Validation\Rule;

/** Edición de usuario (spec 002, FR-013, FR-014): el correo propio no cuenta como repetido. */
class ActualizarUsuarioRequest extends CrearUsuarioRequest
{
    public function authorize(): bool
    {
        $usuario = $this->route('usuario');

        return $usuario instanceof User && ($this->user()?->can('update', $usuario) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $usuario = $this->route('usuario');
        assert($usuario instanceof User);

        return [
            ...parent::rules(),
            'email' => ['required', 'string', 'email', 'max:254', Rule::unique(User::class, 'email')->ignore($usuario->getKey(), '_id')],
        ];
    }
}
