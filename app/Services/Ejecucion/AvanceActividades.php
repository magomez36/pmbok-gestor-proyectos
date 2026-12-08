<?php

namespace App\Services\Ejecucion;

use App\Models\Actividad;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use App\Services\Planificacion\BitacoraPlanificacion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Lo que la 007 escribe en las actividades del cronograma de la 006 (spec 007, historia 2; FR-008, FR-009; research
 * D-02, D-15): su avance y sus fechas reales, calculados a partir de sus tareas, y el cumplimiento de los hitos. La
 * spec 008 los lee para el valor ganado y los hitos cumplidos.
 */
class AvanceActividades
{
    public const MENSAJE_NO_HITO = 'Solo los hitos del cronograma se marcan como cumplidos.';

    public const MENSAJE_FECHA_FUTURA = 'La fecha de cumplimiento no puede ser posterior a hoy.';

    public function __construct(
        private readonly ReglasEjecucion $reglas,
        private readonly BitacoraPlanificacion $bitacora,
    ) {}

    /**
     * Recalcula las actividades indicadas (las de las tareas que cambiaron). Se llama dentro de la transacción del cambio.
     *
     * @param  list<string|null>  $actividadIds
     */
    public function recalcular(Proyecto $proyecto, array $actividadIds): void
    {
        $ids = array_values(array_unique(array_filter($actividadIds)));
        if ($ids === []) {
            return;
        }

        foreach (Actividad::query()->where('proyecto_id', $proyecto->id)->whereKey($ids)->get() as $actividad) {
            if ($actividad->es_hito) {
                continue;
            }

            $tareas = Tarea::query()->where('proyecto_id', $proyecto->id)->where('actividad_id', $actividad->id)->get();
            $actividad->fill(CalculoAvance::de($tareas))->save();
            $this->bitacora->edicion('ejecucion.actividad.avance', 'Avance real de una actividad', self::elemento($actividad, $proyecto), $actividad, $proyecto->id);
        }
    }

    /** @return Collection<int, Actividad> */
    public function hitos(Proyecto $proyecto): Collection
    {
        return Actividad::query()->where('proyecto_id', $proyecto->id)->where('es_hito', true)
            ->orderBy('fin_planificado')->orderBy('orden')->get();
    }

    /** Marca el hito como cumplido en esa fecha (no posterior a hoy) o, con null, lo desmarca. */
    public function marcarHito(Actividad $hito, ?CarbonImmutable $fecha): Actividad
    {
        return $this->reglas->cambiar($hito->proyecto_id, ReglasEjecucion::TRABAJO, function (Proyecto $proyecto) use ($hito, $fecha) {
            $this->reglas->exigir($hito->es_hito ? null : self::MENSAJE_NO_HITO, 'fecha');
            $this->reglas->exigir($fecha?->greaterThan(Hoy::dia()) === true ? self::MENSAJE_FECHA_FUTURA : null, 'fecha');

            $hito->fill([
                'hito_cumplido_en' => $fecha,
                'porcentaje_avance' => $fecha === null ? 0 : 100,
                'inicio_real' => $fecha,
                'fin_real' => $fecha,
            ])->save();

            $accion = $fecha === null ? 'ejecucion.hito.desmarcado' : 'ejecucion.hito.cumplido';
            $this->bitacora->edicion($accion, $fecha === null ? 'Hito desmarcado' : 'Hito cumplido', self::elemento($hito, $proyecto), $hito, $proyecto->id);

            return $hito;
        });
    }

    public static function elemento(Actividad $actividad, Proyecto $proyecto): ElementoAuditado
    {
        return new ElementoAuditado('Actividad', $actividad->id, "{$actividad->nombre} ({$proyecto->codigo})");
    }
}
