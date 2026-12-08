<?php

namespace App\Services\Ejecucion;

use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Tarea;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use App\Services\Inicio\FechasInicio;
use App\Services\Planificacion\BitacoraPlanificacion;
use App\Support\Fechas;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Registro de horas (spec 007, historia 3; FR-011, FR-012; data-model.md → RegistroHoras; research D-11). El costo se
 * fija con la tarifa del miembro al registrar o editar, y no cambia si después cambia la tarifa.
 */
class HorasService
{
    public const MENSAJE_TAREA = 'Elige una tarea de este proyecto.';

    public const MENSAJE_MIEMBRO = 'Elige un miembro que estuviera en el equipo de este proyecto en esa fecha.';

    public const MENSAJE_FECHA_FUTURA = 'La fecha no puede ser posterior a hoy.';

    /** Campos que se registran en la bitácora. */
    private const CAMPOS = ['tarea_id', 'miembro_id', 'fecha', 'horas', 'costo_centavos', 'descripcion'];

    public function __construct(
        private readonly ReglasEjecucion $reglas,
        private readonly BitacoraPlanificacion $bitacora,
    ) {}

    /** @return Collection<int, RegistroHoras> */
    public function listar(Proyecto $proyecto): Collection
    {
        return RegistroHoras::query()->where('proyecto_id', $proyecto->id)->orderBy('fecha', 'desc')->orderBy('created_at', 'desc')->get();
    }

    /** @param  array{tarea_id: string, miembro_id: string, fecha: CarbonImmutable, horas: float, descripcion: string|null}  $datos */
    public function registrar(Proyecto $proyecto, array $datos): RegistroHoras
    {
        return $this->reglas->cambiar($proyecto->id, ReglasEjecucion::TRABAJO, function (Proyecto $proyecto) use ($datos) {
            $miembro = $this->validar($proyecto, $datos, null);

            $registro = RegistroHoras::query()->forceCreate([...$datos, 'proyecto_id' => $proyecto->id, 'costo_centavos' => self::costo($datos['horas'], $miembro)]);
            $this->bitacora->alta('ejecucion.horas.registradas', 'Registro de horas', self::elemento($registro, $miembro, $proyecto), $registro->only(self::CAMPOS), $proyecto->id);

            return $registro;
        });
    }

    /** @param  array{tarea_id: string, miembro_id: string, fecha: CarbonImmutable, horas: float, descripcion: string|null}  $datos */
    public function actualizar(RegistroHoras $registro, array $datos): RegistroHoras
    {
        return $this->reglas->cambiar($registro->proyecto_id, ReglasEjecucion::TRABAJO, function (Proyecto $proyecto) use ($registro, $datos) {
            $miembro = $this->validar($proyecto, $datos, $registro);

            $registro->fill([...$datos, 'costo_centavos' => self::costo($datos['horas'], $miembro)])->save();
            $this->bitacora->edicion('ejecucion.horas.editadas', 'Edición de un registro de horas', self::elemento($registro, $miembro, $proyecto), $registro, $proyecto->id);

            return $registro;
        });
    }

    public function eliminar(RegistroHoras $registro): void
    {
        $this->reglas->cambiar($registro->proyecto_id, ReglasEjecucion::TRABAJO, function (Proyecto $proyecto) use ($registro) {
            $anteriores = $registro->only(self::CAMPOS);
            $miembro = MiembroEquipo::query()->find($registro->miembro_id);
            $registro->delete();
            $this->bitacora->baja('ejecucion.horas.eliminadas', 'Baja de un registro de horas', self::elemento($registro, $miembro, $proyecto), $anteriores, $proyecto->id);
        });
    }

    /** Horas × tarifa por hora del miembro, redondeado al centavo (FR-012). */
    public static function costo(float $horas, MiembroEquipo $miembro): int
    {
        return (int) round($horas * $miembro->costo_hora_centavos);
    }

    public static function elemento(RegistroHoras $registro, ?MiembroEquipo $miembro, Proyecto $proyecto): ElementoAuditado
    {
        $fecha = Fechas::formatear(FechasInicio::diaVisible($registro->fecha), 'fecha');

        return new ElementoAuditado('Registro de horas', $registro->id, ($miembro->nombre ?? 'Miembro').", {$fecha} ({$proyecto->codigo})");
    }

    /**
     * Comprueba la tarea, el miembro en el equipo en esa fecha, la fecha y el máximo de 24 horas por día (FR-011).
     *
     * @param  array{tarea_id: string, miembro_id: string, fecha: CarbonImmutable, horas: float}  $datos
     */
    private function validar(Proyecto $proyecto, array $datos, ?RegistroHoras $registro): MiembroEquipo
    {
        $fecha = $datos['fecha'];
        $this->reglas->exigir($fecha->greaterThan(Hoy::dia()) ? self::MENSAJE_FECHA_FUTURA : null, 'fecha');

        $tarea = Tarea::query()->where('proyecto_id', $proyecto->id)->whereKey($datos['tarea_id'])->exists();
        $this->reglas->exigir($tarea ? null : self::MENSAJE_TAREA, 'tarea_id');

        $miembro = MiembroEquipo::query()->where('proyecto_id', $proyecto->id)->whereKey($datos['miembro_id'])->first();
        $this->reglas->exigir($miembro !== null && self::enElEquipo($miembro, $fecha) ? null : self::MENSAJE_MIEMBRO, 'miembro_id');
        assert($miembro instanceof MiembroEquipo);

        $otras = (float) RegistroHoras::query()->where('proyecto_id', $proyecto->id)->where('miembro_id', $miembro->id)->where('fecha', $fecha)
            ->when($registro !== null, fn ($consulta) => $consulta->where('_id', '!=', $registro?->getKey()))->sum('horas');
        $this->reglas->exigir(round($otras + $datos['horas'], 2) > Horas::MAXIMO ? self::mensajeMaximo($miembro, $fecha, $otras) : null, 'horas');

        return $miembro;
    }

    /** Del día de alta al día de baja, los dos incluidos. */
    private static function enElEquipo(MiembroEquipo $miembro, CarbonImmutable $fecha): bool
    {
        return $miembro->fecha_alta->lessThanOrEqualTo($fecha)
            && ($miembro->fecha_baja === null || $miembro->fecha_baja->greaterThanOrEqualTo($fecha));
    }

    private static function mensajeMaximo(MiembroEquipo $miembro, CarbonImmutable $fecha, float $otras): string
    {
        $dia = Fechas::formatear(FechasInicio::diaVisible($fecha), 'fecha');

        return "Con este registro, {$miembro->nombre} superaría las 24 horas el {$dia}: ya tiene ".Horas::aTexto($otras).' h registradas ese día.';
    }
}
