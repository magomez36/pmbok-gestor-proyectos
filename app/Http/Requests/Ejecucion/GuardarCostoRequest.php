<?php

namespace App\Http\Requests\Ejecucion;

use App\Http\Requests\Planificacion\SolicitudPlanificacion;
use App\Services\Ejecucion\HorasService;
use App\Services\Ejecucion\Hoy;
use Carbon\CarbonImmutable;

/**
 * Costo real (spec 007, FR-013; data-model.md → CostoReal.fecha, .concepto, .monto_centavos). La fecha no futura se
 * marca aquí junto a los demás errores; el tipo del catálogo y que la tarea y la partida sean del proyecto los comprueba
 * CostosService (que también vuelve a comprobar la fecha).
 */
class GuardarCostoRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Hoy::texto()],
            'concepto' => ['required', 'string', 'max:500'],
            'tipo' => ['required', 'string', 'max:40'],
            'monto' => ['required', 'string', $this->reglaImporte(positivo: true)],
            'tarea_id' => ['nullable', 'string', 'max:40'],
            'partida_id' => ['nullable', 'string', 'max:40'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['fecha.before_or_equal' => HorasService::MENSAJE_FECHA_FUTURA];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['fecha' => 'fecha', 'concepto' => 'concepto', 'tipo' => 'tipo de costo', 'monto' => 'importe', 'tarea_id' => 'tarea', 'partida_id' => 'partida del presupuesto'];
    }

    /** @return array{fecha: CarbonImmutable, concepto: string, tipo: string, monto_centavos: int, tarea_id: string|null, partida_id: string|null} */
    public function datosValidados(): array
    {
        $fecha = $this->dia('fecha');
        assert($fecha instanceof CarbonImmutable);

        return [
            'fecha' => $fecha,
            'concepto' => trim((string) $this->validated('concepto')),
            'tipo' => (string) $this->validated('tipo'),
            'monto_centavos' => $this->centavos('monto'),
            'tarea_id' => $this->textoOpcional('tarea_id'),
            'partida_id' => $this->textoOpcional('partida_id'),
        ];
    }
}
