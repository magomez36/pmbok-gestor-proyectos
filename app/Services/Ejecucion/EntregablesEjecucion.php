<?php

namespace App\Services\Ejecucion;

use App\Models\EntregableProducto;
use App\Models\EntregableProyecto;
use App\Models\Enums\EstadoEntregableProducto;
use App\Models\Incidente;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Tarea;
use App\Services\Planificacion\EntregablesPlanificacion;
use App\Services\Portafolio\Fases\EntregablesDeFase;
use App\Services\Portafolio\Fases\ReferenciaEntregable;

/**
 * Reglas de los cuatro entregables de la fase de Ejecución (spec 007, FR-003; data-model.md; research D-03).
 * `sincronizar()` completa o reabre cada uno con `EntregablesDeFase` (spec 003) solo cuando cambia su estado.
 */
class EntregablesEjecucion
{
    public const TAREAS = 'ejecucion.tareas';

    public const TRABAJO = 'ejecucion.registro_trabajo';

    public const INCIDENTES = 'ejecucion.registro_incidentes';

    public const ENTREGAS = 'ejecucion.entregas_cliente';

    /** En el orden del catálogo inicial de la 003. */
    public const CLAVES = [self::TAREAS, self::TRABAJO, self::INCIDENTES, self::ENTREGAS];

    public function __construct(private readonly EntregablesDeFase $entregables) {}

    /**
     * @return array<string, array{cumple: bool, motivo: string|null, comentario: string, referencia: ReferenciaEntregable}>
     */
    public function evaluar(Proyecto $proyecto): array
    {
        return [
            self::TAREAS => $this->tareas($proyecto),
            self::TRABAJO => $this->contados($proyecto, RegistroHoras::query()->where('proyecto_id', $proyecto->id)->count(), 'Todavía no hay horas registradas.', 'Registro de trabajo', 'registro de horas', 'registros de horas'),
            self::INCIDENTES => $this->contados($proyecto, Incidente::query()->where('proyecto_id', $proyecto->id)->count(), 'Todavía no hay incidentes registrados.', 'Registro de incidentes', 'incidente', 'incidentes'),
            self::ENTREGAS => $this->entregas($proyecto),
        ];
    }

    /** Completa o reabre los entregables de la Ejecución según su regla. Idempotente. */
    public function sincronizar(Proyecto $proyecto): void
    {
        $completos = EntregableProyecto::query()->where('proyecto_id', $proyecto->id)->whereIn('clave', self::CLAVES)->pluck('completado', 'clave');

        foreach ($this->evaluar($proyecto) as $clave => $estado) {
            $completo = (bool) ($completos[$clave] ?? false);

            if ($estado['cumple'] && ! $completo) {
                $this->entregables->completar($proyecto, $clave, $estado['comentario'], $estado['referencia']);
            } elseif (! $estado['cumple'] && $completo) {
                $this->entregables->reabrir($proyecto, $clave, (string) $estado['motivo']);
            }
        }
    }

    /** @return array{cumple: bool, motivo: string|null, comentario: string, referencia: ReferenciaEntregable} */
    private function tareas(Proyecto $proyecto): array
    {
        $total = Tarea::query()->where('proyecto_id', $proyecto->id)->count();
        $sinResponsable = Tarea::query()->where('proyecto_id', $proyecto->id)->whereNull('responsable_miembro_id')->count();
        $texto = EntregablesPlanificacion::plural($total, 'tarea', 'tareas');

        $motivo = match (true) {
            $total === 0 => 'Todavía no hay tareas.',
            $sinResponsable > 0 => EntregablesPlanificacion::plural($sinResponsable, 'tarea', 'tareas').' sin responsable.',
            default => null,
        };

        return self::estado($motivo, "Tablero con {$texto}, todas con responsable.", new ReferenciaEntregable('Tablero de tareas', $proyecto->id, $texto));
    }

    /** @return array{cumple: bool, motivo: string|null, comentario: string, referencia: ReferenciaEntregable} */
    private function entregas(Proyecto $proyecto): array
    {
        $estados = EntregableProducto::query()->where('proyecto_id', $proyecto->id)->get(['estado'])->map(fn (EntregableProducto $e) => $e->estado);
        $listos = [EstadoEntregableProducto::Presentado, EstadoEntregableProducto::Aceptado];
        $pendientes = $estados->reject(fn (EstadoEntregableProducto $estado) => in_array($estado, $listos, true))->count();
        $texto = EntregablesPlanificacion::plural($estados->count(), 'entregable', 'entregables');

        $motivo = match (true) {
            $estados->isEmpty() => 'Todavía no hay entregables al cliente.',
            $pendientes > 0 => EntregablesPlanificacion::plural($pendientes, 'entregable', 'entregables').' sin presentar.',
            default => null,
        };

        return self::estado($motivo, "{$texto} presentados o aceptados por el cliente.", new ReferenciaEntregable('Entregables al cliente', $proyecto->id, $texto));
    }

    /** @return array{cumple: bool, motivo: string|null, comentario: string, referencia: ReferenciaEntregable} */
    private function contados(Proyecto $proyecto, int $cantidad, string $motivo, string $tipo, string $singular, string $plural): array
    {
        $texto = EntregablesPlanificacion::plural($cantidad, $singular, $plural);

        return self::estado($cantidad === 0 ? $motivo : null, "{$tipo} con {$texto}.", new ReferenciaEntregable($tipo, $proyecto->id, $texto));
    }

    /** @return array{cumple: bool, motivo: string|null, comentario: string, referencia: ReferenciaEntregable} */
    private static function estado(?string $motivo, string $comentario, ReferenciaEntregable $referencia): array
    {
        return ['cumple' => $motivo === null, 'motivo' => $motivo, 'comentario' => $comentario, 'referencia' => $referencia];
    }
}
