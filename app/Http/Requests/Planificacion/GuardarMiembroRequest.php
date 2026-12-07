<?php

namespace App\Http\Requests\Planificacion;

use Carbon\CarbonImmutable;

/**
 * Miembro del equipo (spec 006, FR-005; data-model.md → MiembroEquipo.nombre, .rol, .correo, .dedicacion_porcentaje,
 * .costo_hora_centavos, .fecha_alta, .fecha_baja). Las fechas son días del calendario (research D-10).
 */
class GuardarMiembroRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'rol' => ['required', 'string', 'max:150'],
            'correo' => ['nullable', 'string', 'email', 'max:254'],
            'dedicacion_porcentaje' => ['required', 'integer', 'between:1,100'],
            'costo_hora' => ['required', 'string', $this->reglaImporte()],
            'fecha_alta' => ['required', 'date_format:Y-m-d'],
            'fecha_baja' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_alta'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'nombre' => 'nombre',
            'rol' => 'rol',
            'correo' => 'correo',
            'dedicacion_porcentaje' => 'dedicación',
            'costo_hora' => 'costo por hora',
            'fecha_alta' => 'fecha de incorporación',
            'fecha_baja' => 'fecha de baja',
        ];
    }

    /**
     * @return array{nombre: string, rol: string, correo: string|null, dedicacion_porcentaje: int, costo_hora_centavos: int, fecha_alta: CarbonImmutable, fecha_baja: CarbonImmutable|null}
     */
    public function datosValidados(): array
    {
        return [
            'nombre' => trim((string) $this->validated('nombre')),
            'rol' => trim((string) $this->validated('rol')),
            'correo' => $this->textoOpcional('correo'),
            'dedicacion_porcentaje' => (int) $this->validated('dedicacion_porcentaje'),
            'costo_hora_centavos' => $this->centavos('costo_hora'),
            'fecha_alta' => $this->dia('fecha_alta') ?? CarbonImmutable::now('UTC')->startOfDay(),
            'fecha_baja' => $this->dia('fecha_baja'),
        ];
    }
}
