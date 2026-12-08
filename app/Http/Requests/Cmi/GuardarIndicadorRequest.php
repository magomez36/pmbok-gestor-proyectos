<?php

namespace App\Http\Requests\Cmi;

use App\Models\Enums\SentidoIndicador;
use App\Models\Enums\UnidadIndicador;
use App\Models\IndicadorKpi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Meta y umbrales de un indicador (spec 010, FR-007; data-model.md). */
class GuardarIndicadorRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->indicador());

        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $numero = ['required', 'numeric', 'decimal:0,2', 'between:'.implode(',', self::limites($this->indicador()))];
        $orden = $this->indicador()->sentido === SentidoIndicador::MayorEsMejor ? 'gte:umbral_amarillo' : 'lte:umbral_amarillo';

        return ['meta' => $numero, 'umbral_verde' => [...$numero, $orden], 'umbral_amarillo' => $numero];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'umbral_verde.gte' => 'En este indicador mayor es mejor: el umbral verde no puede ser menor que el amarillo.',
            'umbral_verde.lte' => 'En este indicador menor es mejor: el umbral verde no puede ser mayor que el amarillo.',
            '*.decimal' => 'Escribe un número con dos decimales como mucho.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['meta' => 'meta', 'umbral_verde' => 'umbral verde', 'umbral_amarillo' => 'umbral amarillo'];
    }

    /** @return array{meta: float, umbral_verde: float, umbral_amarillo: float} */
    public function datos(): array
    {
        return [
            'meta' => (float) $this->validated('meta'),
            'umbral_verde' => (float) $this->validated('umbral_verde'),
            'umbral_amarillo' => (float) $this->validated('umbral_amarillo'),
        ];
    }

    /** @return array{int, int} menor y mayor valor que admite el indicador */
    public static function limites(IndicadorKpi $indicador): array
    {
        return $indicador->unidad === UnidadIndicador::Puntuacion ? [1, 5] : [0, 1000];
    }

    private function indicador(): IndicadorKpi
    {
        $indicador = $this->route('indicador');
        assert($indicador instanceof IndicadorKpi);

        return $indicador;
    }
}
