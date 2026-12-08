<?php

namespace App\Services\Ejecucion;

use App\Models\Actividad;
use App\Models\CostoReal;
use App\Models\ElementoAlcance;
use App\Models\Enums\EstadoTarea;
use App\Models\Incidente;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Tarea;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use App\Services\Planificacion\BitacoraPlanificacion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Tablero Kanban de tareas (spec 007, historia 1; FR-004 a FR-007, FR-010; data-model.md → Tarea; research D-12).
 * Cada cambio recalcula el avance de las actividades afectadas (FR-008) en la misma transacción.
 */
class TareasService
{
    public const MENSAJE_ACTIVIDAD = 'Elige una actividad del cronograma de este proyecto que no sea un hito.';

    public const MENSAJE_ELEMENTO = 'Elige un elemento del alcance de este proyecto.';

    public const MENSAJE_RESPONSABLE = 'Elige un miembro del equipo de este proyecto que no esté dado de baja.';

    public const MENSAJE_CON_REGISTROS = 'No se puede eliminar: tiene horas, costos o incidentes registrados. Si ya no aplica, déjala en su estado actual.';

    /** Campos que se registran en la bitácora. */
    private const CAMPOS = ['titulo', 'descripcion', 'actividad_id', 'elemento_alcance_id', 'responsable_miembro_id', 'inicio_planificado', 'fin_planificado', 'porcentaje_avance', 'estado', 'inicio_real', 'fin_real'];

    public function __construct(
        private readonly ReglasEjecucion $reglas,
        private readonly BitacoraPlanificacion $bitacora,
        private readonly AvanceActividades $avance,
        private readonly Auditoria $auditoria,
    ) {}

    /** @return array<string, Collection<int, Tarea>> una columna por estado, en el orden del tablero */
    public function tablero(Proyecto $proyecto): array
    {
        $tareas = Tarea::query()->where('proyecto_id', $proyecto->id)->orderBy('orden')->orderBy('created_at')->get();
        $columnas = [];

        foreach (EstadoTarea::cases() as $estado) {
            $columnas[$estado->value] = $tareas->filter(fn (Tarea $tarea) => $tarea->estado === $estado)->values();
        }

        return $columnas;
    }

    /** @param  array{titulo: string, descripcion: string|null, actividad_id: string|null, elemento_alcance_id: string|null, responsable_miembro_id: string|null, inicio_planificado: CarbonImmutable|null, fin_planificado: CarbonImmutable|null, porcentaje_avance: int, estado: EstadoTarea}  $datos */
    public function crear(Proyecto $proyecto, array $datos): Tarea
    {
        return $this->reglas->cambiar($proyecto->id, ReglasEjecucion::TRABAJO, function (Proyecto $proyecto) use ($datos) {
            $datos = $this->validar($proyecto, $datos, null);

            $tarea = new Tarea([...self::atributos($datos), 'proyecto_id' => $proyecto->id, 'orden' => self::siguienteOrden($proyecto, $datos['estado'])]);
            self::aplicarEstado($tarea, $datos['estado'], $datos['porcentaje_avance']);
            $tarea->save();

            $this->bitacora->alta('ejecucion.tarea.creada', 'Alta de una tarea', self::elemento($tarea, $proyecto), $tarea->only(self::CAMPOS), $proyecto->id);
            $this->avance->recalcular($proyecto, [$tarea->actividad_id]);

            return $tarea;
        });
    }

    /** @param  array{titulo: string, descripcion: string|null, actividad_id: string|null, elemento_alcance_id: string|null, responsable_miembro_id: string|null, inicio_planificado: CarbonImmutable|null, fin_planificado: CarbonImmutable|null, porcentaje_avance: int, estado: EstadoTarea}  $datos */
    public function actualizar(Tarea $tarea, array $datos): Tarea
    {
        return $this->reglas->cambiar($tarea->proyecto_id, ReglasEjecucion::TRABAJO, function (Proyecto $proyecto) use ($tarea, $datos) {
            $datos = $this->validar($proyecto, $datos, $tarea);
            $actividadAnterior = $tarea->actividad_id;

            if ($tarea->estado !== $datos['estado']) {
                $tarea->orden = self::siguienteOrden($proyecto, $datos['estado']);
            }
            $tarea->fill(self::atributos($datos));
            self::aplicarEstado($tarea, $datos['estado'], $datos['porcentaje_avance']);
            $tarea->save();

            $this->bitacora->edicion('ejecucion.tarea.editada', 'Edición de una tarea', self::elemento($tarea, $proyecto), $tarea, $proyecto->id);
            $this->avance->recalcular($proyecto, [$actividadAnterior, $tarea->actividad_id]);

            return $tarea;
        });
    }

    /** Mueve la tarea a otra columna del tablero (FR-006, FR-007). */
    public function mover(Tarea $tarea, EstadoTarea $estado): Tarea
    {
        return $this->reglas->cambiar($tarea->proyecto_id, ReglasEjecucion::TRABAJO, function (Proyecto $proyecto) use ($tarea, $estado) {
            if ($tarea->estado !== $estado) {
                $tarea->orden = self::siguienteOrden($proyecto, $estado);
            }
            self::aplicarEstado($tarea, $estado, $tarea->porcentaje_avance);
            $tarea->save();

            $this->bitacora->edicion('ejecucion.tarea.movida', 'Cambio de estado de una tarea', self::elemento($tarea, $proyecto), $tarea, $proyecto->id);
            $this->avance->recalcular($proyecto, [$tarea->actividad_id]);

            return $tarea;
        });
    }

    public function eliminar(Tarea $tarea): void
    {
        $this->reglas->cambiar($tarea->proyecto_id, ReglasEjecucion::TRABAJO, function (Proyecto $proyecto) use ($tarea) {
            $this->reglas->exigir($this->impedimentoParaEliminar($tarea), 'tarea');

            $anteriores = $tarea->only(self::CAMPOS);
            $tarea->delete();
            $this->bitacora->baja('ejecucion.tarea.eliminada', 'Baja de una tarea', self::elemento($tarea, $proyecto), $anteriores, $proyecto->id);
            $this->avance->recalcular($proyecto, [$tarea->actividad_id]);
        });
    }

    /** Una tarea con horas, costos o incidentes forma parte del registro de la ejecución y no se borra (FR-010). */
    public function impedimentoParaEliminar(Tarea $tarea): ?string
    {
        $conRegistros = RegistroHoras::query()->where('tarea_id', $tarea->id)->exists()
            || CostoReal::query()->where('tarea_id', $tarea->id)->exists()
            || Incidente::query()->where('tarea_id', $tarea->id)->exists();

        return $conRegistros ? self::MENSAJE_CON_REGISTROS : null;
    }

    /**
     * Crea una tarea por cada actividad del cronograma que no es un hito y no tiene tareas (FR-005). Devuelve cuántas.
     */
    public function generarDesdeCronograma(Proyecto $proyecto): int
    {
        return $this->reglas->cambiar($proyecto->id, ReglasEjecucion::TRABAJO, function (Proyecto $proyecto) {
            $conTareas = Tarea::query()->where('proyecto_id', $proyecto->id)->whereNotNull('actividad_id')->pluck('actividad_id')->unique()->all();
            $pendientes = Actividad::query()->where('proyecto_id', $proyecto->id)->orderBy('inicio_planificado')->orderBy('orden')->get()
                ->reject(fn (Actividad $actividad) => $actividad->es_hito || in_array($actividad->id, $conTareas, true))->values();

            if ($pendientes->isEmpty()) {
                return 0;
            }

            $activos = self::miembrosActivos($proyecto);
            $orden = self::siguienteOrden($proyecto, EstadoTarea::PorHacer);
            foreach ($pendientes as $indice => $actividad) {
                Tarea::query()->forceCreate([
                    'proyecto_id' => $proyecto->id,
                    'actividad_id' => $actividad->id,
                    'elemento_alcance_id' => $actividad->elemento_alcance_id,
                    'responsable_miembro_id' => in_array($actividad->responsable_miembro_id, $activos, true) ? $actividad->responsable_miembro_id : null,
                    'titulo' => $actividad->nombre,
                    'descripcion' => null,
                    'estado' => EstadoTarea::PorHacer,
                    'porcentaje_avance' => 0,
                    'orden' => $orden + $indice,
                    'inicio_planificado' => $actividad->inicio_planificado,
                    'fin_planificado' => $actividad->fin_planificado,
                    'inicio_real' => null,
                    'fin_real' => null,
                ]);
            }

            $this->auditoria->registrar('ejecucion.tareas.generadas', 'Tareas creadas desde el cronograma',
                new ElementoAuditado('Proyecto', $proyecto->id, $proyecto->descripcionCorta()),
                datos: ['tareas' => $pendientes->count(), 'actividades' => $pendientes->pluck('nombre')->all()], proyectoId: $proyecto->id);
            $this->avance->recalcular($proyecto, $pendientes->pluck('id')->all());

            return $pendientes->count();
        });
    }

    public static function elemento(Tarea $tarea, Proyecto $proyecto): ElementoAuditado
    {
        return new ElementoAuditado('Tarea', $tarea->id, "{$tarea->titulo} ({$proyecto->codigo})");
    }

    /**
     * Miembros a los que se les puede asignar trabajo hoy: sin baja o con la baja en el futuro.
     *
     * @return list<string>
     */
    public static function miembrosActivos(Proyecto $proyecto): array
    {
        $hoy = Hoy::dia();

        return MiembroEquipo::query()->where('proyecto_id', $proyecto->id)->get()
            ->filter(fn (MiembroEquipo $miembro) => $miembro->fecha_baja === null || $miembro->fecha_baja->greaterThanOrEqualTo($hoy))
            ->pluck('id')->values()->all();
    }

    /** Estado, avance y fechas reales (FR-007): inicio real al salir de "Por hacer"; avance 100 y fin real en "Hecha". */
    private static function aplicarEstado(Tarea $tarea, EstadoTarea $estado, int $avance): void
    {
        $hecha = $estado === EstadoTarea::Hecha;

        $tarea->estado = $estado;
        $tarea->porcentaje_avance = $hecha ? 100 : $avance;
        if ($estado !== EstadoTarea::PorHacer && $tarea->inicio_real === null) {
            $tarea->inicio_real = Hoy::dia();
        }
        $tarea->fin_real = $hecha ? ($tarea->fin_real ?? Hoy::dia()) : null;
    }

    private static function siguienteOrden(Proyecto $proyecto, EstadoTarea $estado): int
    {
        return (int) Tarea::query()->where('proyecto_id', $proyecto->id)->where('estado', $estado->value)->max('orden') + 1;
    }

    /**
     * Comprueba que las referencias son del proyecto y completa el elemento del alcance con el de la actividad.
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function validar(Proyecto $proyecto, array $datos, ?Tarea $tarea): array
    {
        $actividad = null;
        if ($datos['actividad_id'] !== null) {
            $actividad = Actividad::query()->where('proyecto_id', $proyecto->id)->whereKey($datos['actividad_id'])->first();
            $this->reglas->exigir($actividad === null || $actividad->es_hito ? self::MENSAJE_ACTIVIDAD : null, 'actividad_id');
        }

        if ($datos['elemento_alcance_id'] !== null) {
            $existe = ElementoAlcance::query()->where('proyecto_id', $proyecto->id)->whereKey($datos['elemento_alcance_id'])->exists();
            $this->reglas->exigir($existe ? null : self::MENSAJE_ELEMENTO, 'elemento_alcance_id');
        } else {
            $datos['elemento_alcance_id'] = $actividad?->elemento_alcance_id;
        }

        $responsable = $datos['responsable_miembro_id'];
        $nuevo = $responsable !== null && $responsable !== $tarea?->responsable_miembro_id;
        $this->reglas->exigir($nuevo && ! in_array($responsable, self::miembrosActivos($proyecto), true) ? self::MENSAJE_RESPONSABLE : null, 'responsable_miembro_id');

        return $datos;
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private static function atributos(array $datos): array
    {
        return array_intersect_key($datos, array_flip(['titulo', 'descripcion', 'actividad_id', 'elemento_alcance_id', 'responsable_miembro_id', 'inicio_planificado', 'fin_planificado']));
    }
}
