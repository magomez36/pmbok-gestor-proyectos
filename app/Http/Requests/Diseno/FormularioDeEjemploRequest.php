<?php

namespace App\Http\Requests\Diseno;

use Illuminate\Foundation\Http\FormRequest;

/** Formulario de demostración del catálogo del sistema de diseño: enseña los errores en línea y el resumen. */
class FormularioDeEjemploRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'prioridad' => ['required', 'in:baja,media,alta'],
            'categoria' => ['required', 'in:tecnico,externo,organizacional,gestion,legal,financiero'],
            'fecha_limite' => ['required', 'date', 'after_or_equal:today'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nombre' => 'nombre del riesgo',
            'prioridad' => 'prioridad',
            'categoria' => 'categoría',
            'fecha_limite' => 'fecha límite',
            'descripcion' => 'descripción',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['fecha_limite.after_or_equal' => 'La fecha límite no puede ser anterior a hoy.'];
    }
}
