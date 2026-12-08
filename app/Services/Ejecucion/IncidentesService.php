<?php

namespace App\Services\Ejecucion;

use App\Models\Enums\EstadoIncidente;
use App\Models\Enums\PrioridadIncidente;
use App\Models\Incidente;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use App\Services\Planificacion\BitacoraPlanificacion;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use MongoDB\Driver\Exception\BulkWriteException;

/**
 * Registro de incidentes (spec 007, historia 4; FR-015 a FR-017; data-model.md → Incidente; research D-05, D-09).
 * Los incidentes no se eliminan: se cierran. Se gestionan en Ejecución, Seguimiento y control y Cierre (grupo `entrega`).
 */
class IncidentesService
{
    public const MENSAJE_RESPONSABLE = 'Elige un miembro del equipo de este proyecto que no esté dado de baja.';

    public const MENSAJE_TAREA = 'Elige una tarea de este proyecto.';

    public const MENSAJE_RESOLUCION = 'Escribe cómo se resolvió el incidente.';

    /** Estados a los que se puede pasar desde cada uno (FR-016). */
    private const SIGUIENTES = [
        'abierto' => [EstadoIncidente::EnProceso, EstadoIncidente::Resuelto],
        'en_proceso' => [EstadoIncidente::Resuelto],
        'resuelto' => [EstadoIncidente::Cerrado, EstadoIncidente::Abierto],
        'cerrado' => [EstadoIncidente::Abierto],
    ];

    /** Orden del listado: de Crítica a Baja. */
    private const PRIORIDADES = ['critica' => 0, 'alta' => 1, 'media' => 2, 'baja' => 3];

    /** Campos que se registran en la bitácora. */
    private const CAMPOS = ['codigo', 'titulo', 'descripcion', 'prioridad', 'estado', 'responsable_miembro_id', 'tarea_id', 'reportado_por_cliente', 'reportado_en'];

    public function __construct(
        private readonly ReglasEjecucion $reglas,
        private readonly BitacoraPlanificacion $bitacora,
    ) {}

    /** @return Collection<int, Incidente> primero los no cerrados por prioridad, después los cerrados */
    public function listar(Proyecto $proyecto): Collection
    {
        return Incidente::query()->where('proyecto_id', $proyecto->id)->get()
            ->sortBy(fn (Incidente $incidente) => sprintf('%d-%d-%s',
                $incidente->estado === EstadoIncidente::Cerrado ? 1 : 0,
                self::PRIORIDADES[$incidente->prioridad->value],
                $incidente->codigo,
            ))->values();
    }

    /** @return list<EstadoIncidente> */
    public static function siguientes(EstadoIncidente $estado): array
    {
        return self::SIGUIENTES[$estado->value];
    }

    /**
     * Registra el incidente con el siguiente código; si otro alta se adelantó con el mismo código (índice único
     * `incidentes_codigo_unique`), lo intenta una vez más (D-05).
     *
     * @param  array{titulo: string, descripcion: string, prioridad: PrioridadIncidente, responsable_miembro_id: string, tarea_id: string|null, reportado_por_cliente: bool}  $datos
     */
    public function registrar(Proyecto $proyecto, array $datos): Incidente
    {
        try {
            return $this->alta($proyecto, $datos);
        } catch (BulkWriteException|UniqueConstraintViolationException) {
            return $this->alta($proyecto, $datos);
        }
    }

    /** @param  array{titulo: string, descripcion: string, prioridad: PrioridadIncidente, responsable_miembro_id: string, tarea_id: string|null, reportado_por_cliente: bool}  $datos */
    public function actualizar(Incidente $incidente, array $datos): Incidente
    {
        return $this->reglas->cambiar($incidente->proyecto_id, ReglasEjecucion::ENTREGA, function (Proyecto $proyecto) use ($incidente, $datos) {
            $this->validar($proyecto, $datos, $incidente);

            $incidente->fill($datos)->save();
            $this->bitacora->edicion('ejecucion.incidente.editado', 'Edición de un incidente', self::elemento($incidente, $proyecto), $incidente, $proyecto->id);

            return $incidente;
        });
    }

    /** Cambia el estado (FR-016): resolver exige la resolución; reabrir borra la fecha y la resolución. */
    public function cambiarEstado(Incidente $incidente, EstadoIncidente $estado, ?string $resolucion): Incidente
    {
        return $this->reglas->cambiar($incidente->proyecto_id, ReglasEjecucion::ENTREGA, function (Proyecto $proyecto) use ($incidente, $estado, $resolucion) {
            $permitido = in_array($estado, self::siguientes($incidente->estado), true);
            $this->reglas->exigir($permitido ? null : "Un incidente {$incidente->estado->etiqueta()} no puede pasar a {$estado->etiqueta()}.", 'estado');

            $resolucion = trim((string) $resolucion);
            $resuelto = $estado === EstadoIncidente::Resuelto;
            $this->reglas->exigir($resuelto && $resolucion === '' ? self::MENSAJE_RESOLUCION : null, 'resolucion');

            $incidente->estado = $estado;
            if ($resuelto) {
                $incidente->fill(['resolucion' => $resolucion, 'resuelto_en' => now()]);
            } elseif ($estado === EstadoIncidente::Abierto) {
                $incidente->fill(['resolucion' => null, 'resuelto_en' => null]);
            }
            $incidente->save();

            $this->bitacora->edicion('ejecucion.incidente.estado', 'Cambio de estado de un incidente', self::elemento($incidente, $proyecto), $incidente, $proyecto->id);

            return $incidente;
        });
    }

    public static function elemento(Incidente $incidente, Proyecto $proyecto): ElementoAuditado
    {
        return new ElementoAuditado('Incidente', $incidente->id, "{$incidente->codigo} ({$proyecto->codigo})");
    }

    /** INC-01, INC-02…: el siguiente al mayor código del proyecto. */
    protected function siguienteCodigo(Proyecto $proyecto): string
    {
        $mayor = Incidente::query()->where('proyecto_id', $proyecto->id)->pluck('codigo')
            ->map(fn (string $codigo) => preg_match('/^INC-(\d+)$/', $codigo, $partes) === 1 ? (int) $partes[1] : 0)
            ->max() ?? 0;

        return sprintf('INC-%02d', $mayor + 1);
    }

    /** @param  array{titulo: string, descripcion: string, prioridad: PrioridadIncidente, responsable_miembro_id: string, tarea_id: string|null, reportado_por_cliente: bool}  $datos */
    private function alta(Proyecto $proyecto, array $datos): Incidente
    {
        return $this->reglas->cambiar($proyecto->id, ReglasEjecucion::ENTREGA, function (Proyecto $proyecto) use ($datos) {
            $this->validar($proyecto, $datos, null);

            $incidente = Incidente::query()->forceCreate([
                ...$datos,
                'proyecto_id' => $proyecto->id,
                'codigo' => $this->siguienteCodigo($proyecto),
                'estado' => EstadoIncidente::Abierto,
                'reportado_en' => now(),
                'resuelto_en' => null,
                'resolucion' => null,
            ]);
            $this->bitacora->alta('ejecucion.incidente.registrado', 'Registro de un incidente', self::elemento($incidente, $proyecto), $incidente->only(self::CAMPOS), $proyecto->id);

            return $incidente;
        });
    }

    /** @param  array{responsable_miembro_id: string, tarea_id: string|null}  $datos */
    private function validar(Proyecto $proyecto, array $datos, ?Incidente $incidente): void
    {
        $responsable = $datos['responsable_miembro_id'];
        $valido = $responsable === $incidente?->responsable_miembro_id || in_array($responsable, TareasService::miembrosActivos($proyecto), true);
        $this->reglas->exigir($valido ? null : self::MENSAJE_RESPONSABLE, 'responsable_miembro_id');

        $tarea = $datos['tarea_id'] === null || Tarea::query()->where('proyecto_id', $proyecto->id)->whereKey($datos['tarea_id'])->exists();
        $this->reglas->exigir($tarea ? null : self::MENSAJE_TAREA, 'tarea_id');
    }
}
