<?php

namespace App\Http\Requests\Planificacion;

use App\Models\Enums\TipoDependencia;
use App\Services\Planificacion\Importe;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Validation\Validator;

/**
 * Actividad o hito del cronograma (spec 006, FR-011, FR-012; data-model.md → Actividad.nombre, .inicio_planificado,
 * .fin_planificado, .es_hito, .valor_planificado_centavos, .orden, .dependencias). Las filas de dependencia sin
 * predecesora se ignoran (formulario sin JavaScript, research D-13); las reglas que dependen del cronograma las
 * comprueba CronogramaService.
 */
class GuardarActividadRequest extends SolicitudPlanificacion
{
    public const MAXIMO_DEPENDENCIAS = 10;

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'elemento_alcance_id' => ['nullable', 'string', 'max:40'],
            'inicio_planificado' => ['required', 'date_format:Y-m-d'],
            'fin_planificado' => ['required', 'date_format:Y-m-d', 'after_or_equal:inicio_planificado'],
            'es_hito' => ['required', 'in:si,no'],
            'valor_planificado' => ['required', 'string', $this->reglaImporte()],
            'responsable_miembro_id' => ['nullable', 'string', 'max:40'],
            'orden' => ['required', 'integer', 'min:1', 'max:9999'],
            // Un solo error del grupo, que se ve junto a las predecesoras (los controles con corchetes no lo muestran).
            'dependencias' => ['nullable', 'array', 'max:'.self::MAXIMO_DEPENDENCIAS, $this->reglaDependencias()],
        ];
    }

    /**
     * Un hito dura cero días y no tiene valor planificado (FR-012).
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || $this->input('es_hito') !== 'si') {
                return;
            }

            if ($this->input('inicio_planificado') !== $this->input('fin_planificado')) {
                $validator->errors()->add('fin_planificado', 'Un hito dura cero días: su fecha de fin es la de inicio.');
            }

            if (Importe::aCentavos((string) $this->input('valor_planificado')) !== 0) {
                $validator->errors()->add('valor_planificado', 'Un hito no tiene valor planificado: escribe 0.');
            }
        }];
    }

    /** Cada fila con predecesora: tipo válido y desfase entero entre −365 y 365. */
    private function reglaDependencias(): Closure
    {
        return function (string $atributo, mixed $valor, Closure $fallo) {
            foreach (array_values((array) $valor) as $indice => $fila) {
                $fila = (array) $fila;
                if (! filled($fila['actividad_id'] ?? null)) {
                    continue;
                }

                $numero = $indice + 1;
                $desfase = $fila['desfase_dias'] ?? '0';

                if (TipoDependencia::tryFrom((string) ($fila['tipo'] ?? '')) === null) {
                    $fallo("Predecesora {$numero}: elige un tipo de dependencia válido.");

                    return;
                }

                if (filled($desfase) && (filter_var($desfase, FILTER_VALIDATE_INT) === false || abs((int) $desfase) > 365)) {
                    $fallo("Predecesora {$numero}: el desfase debe ser un número entero de días entre -365 y 365.");

                    return;
                }
            }
        };
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'nombre' => 'nombre',
            'elemento_alcance_id' => 'elemento del alcance',
            'inicio_planificado' => 'inicio planificado',
            'fin_planificado' => 'fin planificado',
            'es_hito' => 'es un hito',
            'valor_planificado' => 'valor planificado',
            'responsable_miembro_id' => 'responsable',
            'orden' => 'orden',
            'dependencias' => 'dependencias',
        ];
    }

    /**
     * @return array{nombre: string, elemento_alcance_id: string|null, inicio_planificado: CarbonImmutable, fin_planificado: CarbonImmutable, es_hito: bool, valor_planificado_centavos: int, responsable_miembro_id: string|null, orden: int, dependencias: list<array{actividad_id: string, tipo: string, desfase_dias: int}>}
     */
    public function datosValidados(): array
    {
        $filas = (array) ($this->validated('dependencias') ?? []);
        $dependencias = [];
        foreach ($filas as $fila) {
            if (is_array($fila) && filled($fila['actividad_id'] ?? null)) {
                $dependencias[] = ['actividad_id' => (string) $fila['actividad_id'], 'tipo' => (string) ($fila['tipo'] ?? 'fs'), 'desfase_dias' => (int) ($fila['desfase_dias'] ?? 0)];
            }
        }

        return [
            'nombre' => trim((string) $this->validated('nombre')),
            'elemento_alcance_id' => $this->textoOpcional('elemento_alcance_id'),
            'inicio_planificado' => $this->dia('inicio_planificado') ?? CarbonImmutable::now('UTC')->startOfDay(),
            'fin_planificado' => $this->dia('fin_planificado') ?? CarbonImmutable::now('UTC')->startOfDay(),
            'es_hito' => $this->validated('es_hito') === 'si',
            'valor_planificado_centavos' => $this->centavos('valor_planificado'),
            'responsable_miembro_id' => $this->textoOpcional('responsable_miembro_id'),
            'orden' => (int) $this->validated('orden'),
            'dependencias' => $dependencias,
        ];
    }
}
