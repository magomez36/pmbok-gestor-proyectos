<?php

namespace App\Services\Cierre;

use App\Models\Enums\Fase;
use App\Models\LeccionAprendida;
use App\Models\Proyecto;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambio;
use App\Services\Planificacion\EntregablesPlanificacion;
use App\Services\Portafolio\Fases\ReferenciaEntregable;
use App\Services\Portafolio\GestionProyectosService;
use Illuminate\Support\Collection;

/**
 * Consolidación de las lecciones aprendidas (spec 009, historia 3; FR-009, FR-010; research D-05).
 *
 * Las lecciones las registra la pantalla de la spec 008 (con la fase actual); esta spec solo las agrupa y las marca como
 * consolidadas, todas a la vez. La 008 ya no deja editar una lección consolidada.
 */
class LeccionesCierre
{
    public const MENSAJE_SIN_LECCIONES = 'Todavía no hay lecciones aprendidas: registra al menos una antes de consolidarlas.';

    public function __construct(
        private readonly ReglasCierre $reglas,
        private readonly EntregablesCierre $entregables,
        private readonly Auditoria $auditoria,
    ) {}

    /**
     * Lecciones del proyecto agrupadas por fase, en el orden del ciclo de vida; solo las fases que tienen alguna.
     *
     * @return list<array{fase: Fase, lecciones: Collection<int, LeccionAprendida>}>
     */
    public function porFase(Proyecto $proyecto): array
    {
        $lecciones = LeccionAprendida::query()->where('proyecto_id', $proyecto->id)->orderBy('registrada_en')->orderBy('titulo')->get();
        $grupos = [];

        foreach (Fase::enOrden() as $fase) {
            $deLaFase = $lecciones->filter(fn (LeccionAprendida $l) => $l->fase === $fase)->values();
            if ($deLaFase->isNotEmpty()) {
                $grupos[] = ['fase' => $fase, 'lecciones' => $deLaFase];
            }
        }

        return $grupos;
    }

    /** Marca como consolidadas todas las lecciones del proyecto y completa el entregable (FR-010). */
    public function consolidar(Proyecto $proyecto): void
    {
        $this->reglas->cambiar($proyecto->id, function (Proyecto $proyecto) {
            $total = LeccionAprendida::query()->where('proyecto_id', $proyecto->id)->count();
            $this->reglas->exigir($total === 0 ? self::MENSAJE_SIN_LECCIONES : null);

            $sinConsolidar = LeccionAprendida::query()->where('proyecto_id', $proyecto->id)->where('consolidada', false);
            $pendientes = $sinConsolidar->clone()->get(['_id'])->map(fn (LeccionAprendida $leccion) => $leccion->id)->all();
            $sinConsolidar->update(['consolidada' => true]);

            $this->auditoria->registrar(
                'cierre.lecciones.consolidadas',
                'Consolidación de las lecciones aprendidas',
                GestionProyectosService::elemento($proyecto),
                [new Cambio('consolidadas', $total - count($pendientes), $total)],
                ['lecciones' => $pendientes],
                $proyecto->id,
            );

            $texto = EntregablesPlanificacion::plural($total, 'lección consolidada', 'lecciones consolidadas');
            $this->entregables->completar($proyecto, CondicionesCierre::LECCIONES, $texto.'.', new ReferenciaEntregable('Lecciones aprendidas', $proyecto->id, $texto.'.'));
        });
    }
}
