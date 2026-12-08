<?php

namespace App\Http\Requests\Ejecucion;

use App\Http\Requests\Planificacion\SolicitudPlanificacion;
use App\Services\Ejecucion\Horas;
use App\Services\Ejecucion\HorasService;
use App\Services\Ejecucion\Hoy;
use Carbon\CarbonImmutable;
use Closure;

/**
 * Registro de horas (spec 007, FR-011; data-model.md → RegistroHoras.fecha, .horas, .descripcion). La fecha no futura se
 * marca aquí junto a los demás errores; la tarea, el miembro en el equipo en esa fecha y las 24 horas por día los
 * comprueba HorasService (que también vuelve a comprobar la fecha).
 */
class GuardarHorasRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'tarea_id' => ['required', 'string', 'max:40'],
            'miembro_id' => ['required', 'string', 'max:40'],
            'fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.Hoy::texto()],
            'horas' => ['required', 'string', function (string $atributo, mixed $valor, Closure $fallo) {
                if (! is_string($valor) || ! Horas::esValido($valor)) {
                    $fallo('Escribe las horas con coma decimal, de 0,01 a 24; por ejemplo 2,5.');
                }
            }],
            'descripcion' => ['nullable', 'string', 'max:500'],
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
        return ['tarea_id' => 'tarea', 'miembro_id' => 'miembro del equipo', 'fecha' => 'fecha', 'horas' => 'horas', 'descripcion' => 'descripción'];
    }

    /** @return array{tarea_id: string, miembro_id: string, fecha: CarbonImmutable, horas: float, descripcion: string|null} */
    public function datosValidados(): array
    {
        $fecha = $this->dia('fecha');
        assert($fecha instanceof CarbonImmutable);

        return [
            'tarea_id' => (string) $this->validated('tarea_id'),
            'miembro_id' => (string) $this->validated('miembro_id'),
            'fecha' => $fecha,
            'horas' => Horas::aNumero((string) $this->validated('horas')),
            'descripcion' => $this->textoOpcional('descripcion'),
        ];
    }
}
