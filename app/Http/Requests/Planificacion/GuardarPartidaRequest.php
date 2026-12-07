<?php

namespace App\Http\Requests\Planificacion;

/**
 * Partida del presupuesto (spec 006, FR-016; data-model.md → PartidaPresupuesto.descripcion, .monto_centavos,
 * .es_reserva). La categoría activa del catálogo y la actividad del proyecto las comprueba PresupuestoService.
 */
class GuardarPartidaRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'categoria' => ['required', 'string', 'max:40'],
            'descripcion' => ['required', 'string', 'max:500'],
            'monto' => ['required', 'string', $this->reglaImporte(positivo: true)],
            'actividad_id' => ['nullable', 'string', 'max:40'],
            'es_reserva' => ['required', 'in:si,no'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['categoria' => 'categoría', 'descripcion' => 'descripción', 'monto' => 'importe', 'actividad_id' => 'actividad', 'es_reserva' => 'reserva de contingencia'];
    }

    /** @return array{categoria: string, descripcion: string, monto_centavos: int, actividad_id: string|null, es_reserva: bool} */
    public function datosValidados(): array
    {
        return [
            'categoria' => (string) $this->validated('categoria'),
            'descripcion' => trim((string) $this->validated('descripcion')),
            'monto_centavos' => $this->centavos('monto'),
            'actividad_id' => $this->textoOpcional('actividad_id'),
            'es_reserva' => $this->validated('es_reserva') === 'si',
        ];
    }
}
