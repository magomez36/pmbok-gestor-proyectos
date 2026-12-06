<?php

namespace App\Http\Requests\Acceso;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** Nueva contraseña (spec 002, FR-009): al menos 8 caracteres, confirmada y distinta del correo. */
class RestablecerContrasenaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => [
                'required', 'string', 'confirmed', Password::min(8),
                // FR-009: distinta del correo sin distinguir mayúsculas (el correo ya llega normalizado).
                function (string $atributo, mixed $valor, Closure $fallar): void {
                    if (is_string($valor) && User::normalizarCorreo($valor) === $this->input('email')) {
                        $fallar('La contraseña no puede ser igual a tu correo.');
                    }
                },
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => User::normalizarCorreo($this->input('email'))]);
        }
    }
}
