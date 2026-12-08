<?php

namespace App\Http\Requests\Control;

use App\Models\Enums\TipoLineaBase;
use App\Services\Control\ImporteConSigno;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Análisis de impacto de una solicitud de cambio (spec 008, FR-007). Los días y el costo son distintos de cero solo si el
 * cambio afecta a esa línea base.
 */
class AnalizarCambioRequest extends GestionControlRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'lineas' => ['required', 'array', 'min:1'],
            'lineas.*' => ['string', Rule::enum(TipoLineaBase::class)],
            'alcance' => [Rule::requiredIf(fn () => $this->afecta(TipoLineaBase::Alcance)), 'nullable', 'string', 'max:2000'],
            'cronograma_dias' => ['required', 'integer', 'between:-3650,3650'],
            'costo' => ['required', 'string', 'max:20'],
            'riesgos' => ['required', 'string', 'max:2000'],
            'calidad' => ['required', 'string', 'max:2000'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validador) {
            $errores = $validador->errors();
            $costo = ImporteConSigno::aCentavos($this->string('costo')->value());

            if (! $errores->has('cronograma_dias') && ($this->integer('cronograma_dias') !== 0) !== $this->afecta(TipoLineaBase::Cronograma)) {
                $errores->add('cronograma_dias', $this->afecta(TipoLineaBase::Cronograma)
                    ? 'El cambio afecta al cronograma: indica cuántos días suma o resta.'
                    : 'Escribe 0 días o marca el cronograma entre las líneas base afectadas.');
            }

            if ($errores->has('costo')) {
                return;
            }

            if ($costo === null) {
                $errores->add('costo', 'Escribe el importe en dólares, por ejemplo 1.500,00.');
            } elseif (($costo !== 0) !== $this->afecta(TipoLineaBase::Costo)) {
                $errores->add('costo', $this->afecta(TipoLineaBase::Costo)
                    ? 'El cambio afecta al costo: indica cuánto suma o resta.'
                    : 'Escribe 0 o marca el costo entre las líneas base afectadas.');
            }
        }];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'lineas.required' => 'Elige al menos una línea base afectada.',
            'lineas.*.enum' => 'Elige líneas base de la lista.',
            'alcance.required' => 'El cambio afecta al alcance: describe cómo.',
            'cronograma_dias.integer' => 'Escribe un número entero de días.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['alcance' => 'impacto en el alcance', 'cronograma_dias' => 'días', 'costo' => 'costo', 'riesgos' => 'impacto en los riesgos', 'calidad' => 'impacto en la calidad'];
    }

    /** @return list<TipoLineaBase> */
    public function lineas(): array
    {
        return array_values(array_filter(TipoLineaBase::cases(), $this->afecta(...)));
    }

    /** @return array{alcance: string, cronograma_dias: int, costo_centavos: int, riesgos: string, calidad: string} */
    public function impacto(): array
    {
        return [
            'alcance' => (string) $this->texto('alcance'),
            'cronograma_dias' => (int) $this->validated('cronograma_dias'),
            'costo_centavos' => (int) ImporteConSigno::aCentavos((string) $this->validated('costo')),
            'riesgos' => (string) $this->validated('riesgos'),
            'calidad' => (string) $this->validated('calidad'),
        ];
    }

    private function afecta(TipoLineaBase $tipo): bool
    {
        return in_array($tipo->value, (array) $this->input('lineas'), true);
    }
}
