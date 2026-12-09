<?php

namespace App\Http\Requests\Demo;

use App\Services\Demo\GuiaDeUso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Rol de la guía que se quiere leer (spec 012, contracts/rutas-http.md). La guía es para cualquier persona con
 * sesión: el gerente puede leer la del Superadmin y al revés, porque solo describe pantallas.
 */
class VerGuiaRequest extends FormRequest
{
    protected $redirectRoute = 'demo.guia';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return ['rol' => ['nullable', Rule::in(array_keys(GuiaDeUso::ROLES))]];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['rol' => 'rol'];
    }

    public function rol(): ?string
    {
        $rol = $this->validated('rol');

        return is_string($rol) ? $rol : null;
    }
}
