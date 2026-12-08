<?php

namespace App\Http\Requests\Cmi;

use App\Models\Proyecto;
use App\Support\Fechas;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Satisfacción del sponsor de un proyecto (spec 010, FR-004; data-model.md). */
class RegistrarSatisfaccionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $proyecto = $this->route('proyecto');
        assert($proyecto instanceof Proyecto);
        Gate::authorize('proyecto.gestionar', $proyecto);

        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'valor' => ['required', 'integer', 'between:1,5'],
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Fechas::ahora()->toDateString()],
            'nota' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $valor = 'Elige una puntuación de 1 a 5.';

        return [
            'valor.required' => $valor,
            'valor.integer' => $valor,
            'valor.between' => $valor,
            'fecha.date_format' => 'Elige una fecha válida.',
            'fecha.before_or_equal' => 'La fecha no puede ser futura.',
        ];
    }

    public function valor(): int
    {
        return (int) $this->validated('valor');
    }

    /** Día del calendario a medianoche UTC, como lo guarda el contrato de la 003. */
    public function fecha(): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $this->validated('fecha'), 'UTC');
    }

    public function nota(): ?string
    {
        $nota = $this->validated('nota');

        return is_string($nota) && $nota !== '' ? $nota : null;
    }
}
