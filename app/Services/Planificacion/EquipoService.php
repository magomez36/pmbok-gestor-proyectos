<?php

namespace App\Services\Planificacion;

use App\Models\Actividad;
use App\Models\AsignacionRaci;
use App\Models\Comunicacion;
use App\Models\Incidente;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Riesgo;
use App\Models\Tarea;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Equipo del proyecto (spec 006, historia 1; FR-005, FR-006; data-model.md → miembros_equipo; research D-19).
 * Se mantiene en cualquier fase mientras el proyecto no esté cerrado (grupo `vivo`). Las capacitaciones no son de
 * esta spec: se crean vacías y no se tocan.
 */
class EquipoService
{
    use RegistraEnBitacora;

    /** Campos que se registran en la bitácora. */
    private const CAMPOS = ['nombre', 'rol', 'correo', 'dedicacion_porcentaje', 'costo_hora_centavos', 'fecha_alta', 'fecha_baja'];

    public function __construct(
        private readonly Auditoria $auditoria,
        private readonly ReglasPlanificacion $reglas,
    ) {}

    /** @return Collection<int, MiembroEquipo> */
    public function listar(Proyecto $proyecto): Collection
    {
        return MiembroEquipo::query()->where('proyecto_id', $proyecto->id)->orderBy('nombre')->orderBy('_id')->get();
    }

    /**
     * @param  array{nombre: string, rol: string, correo: string|null, dedicacion_porcentaje: int, costo_hora_centavos: int, fecha_alta: CarbonImmutable, fecha_baja: CarbonImmutable|null}  $datos
     */
    public function crear(Proyecto $proyecto, array $datos): MiembroEquipo
    {
        return $this->reglas->cambiar($proyecto->id, ReglasPlanificacion::VIVO, function (Proyecto $proyecto) use ($datos) {
            $miembro = MiembroEquipo::query()->forceCreate([...self::atributos($datos), 'proyecto_id' => $proyecto->id, 'capacitaciones' => []]);
            $this->registrarAlta('planificacion.miembro.creado', 'Alta de un miembro del equipo', self::elemento($miembro, $proyecto), $miembro->only(self::CAMPOS), $proyecto->id);

            return $miembro;
        });
    }

    /**
     * @param  array{nombre: string, rol: string, correo: string|null, dedicacion_porcentaje: int, costo_hora_centavos: int, fecha_alta: CarbonImmutable, fecha_baja: CarbonImmutable|null}  $datos
     */
    public function actualizar(MiembroEquipo $miembro, array $datos): MiembroEquipo
    {
        return $this->reglas->cambiar($miembro->proyecto_id, ReglasPlanificacion::VIVO, function (Proyecto $proyecto) use ($miembro, $datos) {
            $miembro->fill(self::atributos($datos))->save();
            $this->registrarEdicion('planificacion.miembro.editado', 'Edición de un miembro del equipo', self::elemento($miembro, $proyecto), $miembro, $proyecto->id);

            return $miembro;
        });
    }

    public function eliminar(MiembroEquipo $miembro): void
    {
        $this->reglas->cambiar($miembro->proyecto_id, ReglasPlanificacion::VIVO, function (Proyecto $proyecto) use ($miembro) {
            $this->reglas->exigir($this->impedimentoParaEliminar($miembro), 'miembro');

            $anteriores = $miembro->only(self::CAMPOS);
            $miembro->delete();
            $this->registrarBaja('planificacion.miembro.eliminado', 'Baja de un miembro del equipo', self::elemento($miembro, $proyecto), $anteriores, $proyecto->id);
        });
    }

    /** Motivo por el que no se puede eliminar: lo referencian la planificación o la ejecución (FR-006). */
    public function impedimentoParaEliminar(MiembroEquipo $miembro): ?string
    {
        $proyecto = $miembro->proyecto_id;
        $cuenta = fn (string $modelo, string $campo) => $modelo::query()->where('proyecto_id', $proyecto)->where($campo, $miembro->id)->count();

        $referencias = array_filter([
            'es responsable de' => array_filter([
                Referencias::texto($cuenta(Actividad::class, 'responsable_miembro_id'), 'actividad', 'actividades'),
                Referencias::texto($cuenta(Riesgo::class, 'responsable_miembro_id'), 'riesgo', 'riesgos'),
                Referencias::texto($cuenta(Comunicacion::class, 'responsable_miembro_id'), 'comunicación', 'comunicaciones'),
                Referencias::texto($cuenta(Tarea::class, 'responsable_miembro_id'), 'tarea', 'tareas'),
                Referencias::texto($cuenta(Incidente::class, 'responsable_miembro_id'), 'incidente', 'incidentes'),
            ]),
            'tiene' => array_filter([
                Referencias::texto($cuenta(AsignacionRaci::class, 'miembro_id'), 'asignación RACI', 'asignaciones RACI'),
                Referencias::texto($cuenta(RegistroHoras::class, 'miembro_id'), 'registro de horas', 'registros de horas'),
            ]),
        ]);

        if ($referencias === []) {
            return null;
        }

        return 'No se puede eliminar: '.Referencias::frase($referencias).'. Registra su fecha de baja en su lugar.';
    }

    public static function elemento(MiembroEquipo $miembro, Proyecto $proyecto): ElementoAuditado
    {
        return new ElementoAuditado('Miembro del equipo', $miembro->id, "{$miembro->nombre} ({$proyecto->codigo})");
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private static function atributos(array $datos): array
    {
        return array_intersect_key($datos, array_flip(self::CAMPOS));
    }
}
