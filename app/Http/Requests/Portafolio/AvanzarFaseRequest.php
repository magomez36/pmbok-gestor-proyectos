<?php

namespace App\Http\Requests\Portafolio;

use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Services\Portafolio\Fases\AprobacionFase;
use App\Services\Portafolio\Fases\MotorFases;
use App\Support\Fechas;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Paso de fase con la aprobación registrada (spec 003, FR-016, FR-017; data-model.md →
 * proyectos.transiciones[].aprobacion y .comentario). `fase` es la fase que la persona estaba viendo.
 */
class AvanzarFaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $proyecto = $this->route('proyecto');
        assert($proyecto instanceof Proyecto);
        Gate::authorize('cambiarFase', $proyecto);

        return true;
    }

    /**
     * Reglas, también para la revisión del cierre (GET), que no pasa por este Form Request.
     *
     * @return array<string, list<mixed>>
     */
    public static function reglas(): array
    {
        return [
            'fase' => ['required', Rule::enum(Fase::class)],
            // "Hoy" es el de la zona de presentación: a las 22:00 en Guayaquil ya es mañana en UTC.
            'fecha_aprobacion' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Fechas::ahora()->toDateString()],
            'aprobado_por' => ['required', 'string', 'max:150'],
            'rol_aprobador' => ['required', 'string', 'max:150'],
            'comentario' => ['required', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public static function mensajes(): array
    {
        return [
            'fase.required' => MotorFases::MENSAJE_FASE_CAMBIADA,
            'fase.enum' => MotorFases::MENSAJE_FASE_CAMBIADA,
            'fecha_aprobacion.date_format' => 'La fecha de la aprobación debe tener el formato AAAA-MM-DD.',
            'fecha_aprobacion.before_or_equal' => 'La fecha de la aprobación no puede ser posterior a hoy.',
        ];
    }

    /** @return array<string, string> */
    public static function atributos(): array
    {
        return [
            'fecha_aprobacion' => 'fecha de la aprobación',
            'aprobado_por' => 'quién aprobó',
            'rol_aprobador' => 'rol de quien aprobó',
            'comentario' => 'comentario',
        ];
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
        return self::atributos();
    }

    public function fase(): Fase
    {
        return Fase::from($this->string('fase')->value());
    }

    public function aprobacion(): AprobacionFase
    {
        return self::aprobacionDe($this->safe()->all());
    }

    /**
     * @param  array<string, mixed>  $datos  datos ya validados
     */
    public static function aprobacionDe(array $datos): AprobacionFase
    {
        return new AprobacionFase(
            CarbonImmutable::createFromFormat('!Y-m-d', (string) $datos['fecha_aprobacion'], Fechas::zona()) ?: CarbonImmutable::today(Fechas::zona()),
            (string) $datos['aprobado_por'],
            (string) $datos['rol_aprobador'],
            (string) $datos['comentario'],
        );
    }
}
