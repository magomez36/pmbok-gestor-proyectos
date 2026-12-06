<?php

namespace App\Http\Requests\Portafolio;

use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Services\Portafolio\Fases\MotorFases;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Retroceso de fase con el motivo (spec 003, FR-018; data-model.md → proyectos.transiciones[].comentario). */
class RetrocederFaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $proyecto = $this->route('proyecto');
        assert($proyecto instanceof Proyecto);
        Gate::authorize('cambiarFase', $proyecto);

        return true;
    }

    /** @return array<string, list<mixed>> */
    public static function reglas(): array
    {
        return [
            'fase' => ['required', Rule::enum(Fase::class)],
            'motivo' => ['required', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public static function mensajes(): array
    {
        return ['fase.required' => MotorFases::MENSAJE_FASE_CAMBIADA, 'fase.enum' => MotorFases::MENSAJE_FASE_CAMBIADA];
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return self::reglas();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return self::mensajes();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['motivo' => 'motivo'];
    }

    public function fase(): Fase
    {
        return Fase::from($this->string('fase')->value());
    }

    public function motivo(): string
    {
        return $this->string('motivo')->value();
    }
}
