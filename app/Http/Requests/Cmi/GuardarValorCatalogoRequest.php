<?php

namespace App\Http\Requests\Cmi;

use App\Models\Catalogo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Alta y edición de un valor de catálogo (spec 010, FR-008; data-model.md). `activo` solo se elige al editar. */
class GuardarValorCatalogoRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('catalogo') ?? Catalogo::class);

        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:60'],
            ...($this->isMethod('PUT') ? ['activo' => ['required', 'in:0,1']] : []),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['activo.required' => 'Indica si el valor está activo.', 'activo.in' => 'Indica si el valor está activo.'];
    }

    public function nombre(): string
    {
        return (string) $this->validated('nombre');
    }

    public function activo(): bool
    {
        return $this->validated('activo') === '1';
    }
}
