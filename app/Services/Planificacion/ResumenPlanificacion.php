<?php

namespace App\Services\Planificacion;

use App\Models\DefinicionEntregable;
use App\Models\EntregableProyecto;
use App\Models\Enums\Fase;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use Carbon\CarbonImmutable;

/**
 * Estado de la planificación de un proyecto para el resumen y la tarjeta del detalle del proyecto (spec 006, FR-031,
 * FR-032; research D-17): los entregables activos de la fase de Planificación (los nueve del catálogo y los manuales
 * del Superadmin) con su estado, el motivo de los pendientes y la pantalla donde se completan.
 */
class ResumenPlanificacion
{
    /** Pantalla donde se completa cada entregable automático. */
    public const PANTALLAS = [
        EntregablesPlanificacion::ENFOQUE => 'planificacion.enfoque.edit',
        EntregablesPlanificacion::ALCANCE => 'planificacion.alcance.index',
        EntregablesPlanificacion::CRONOGRAMA => 'planificacion.cronograma.index',
        EntregablesPlanificacion::PRESUPUESTO => 'planificacion.presupuesto.index',
        EntregablesPlanificacion::RACI => 'planificacion.raci.index',
        EntregablesPlanificacion::RIESGOS => 'planificacion.riesgos.index',
        EntregablesPlanificacion::COMUNICACIONES => 'planificacion.comunicaciones.index',
        EntregablesPlanificacion::CRITERIOS => 'planificacion.criterios.index',
        EntregablesPlanificacion::LINEAS_BASE => 'planificacion.aprobacion.create',
    ];

    public function __construct(private readonly EntregablesPlanificacion $entregables) {}

    /**
     * La pantalla de las líneas base es la aprobación mientras no estén aprobadas (solo para quien gestiona) y, después,
     * su historial en Seguimiento y control (spec 008).
     *
     * @return array{entregables: list<array{clave: string, nombre: string, obligatorio: bool, completo: bool, motivo: string|null, url: string|null}>, completos: int, total: int, aprobadaEn: CarbonImmutable|null}
     */
    public function para(Proyecto $proyecto, bool $puedeGestionar = true): array
    {
        $definiciones = DefinicionEntregable::query()->where('fase', Fase::Planificacion->value)->where('activo', true)->orderBy('orden')->get();
        $completos = EntregableProyecto::query()->where('proyecto_id', $proyecto->id)->where('fase', Fase::Planificacion->value)
            ->pluck('completado', 'clave');
        $evaluacion = $this->entregables->evaluar($proyecto);
        $aprobadaEn = PlanProyecto::query()->where('proyecto_id', $proyecto->id)->first()?->aprobado_en;
        $pantallas = [...self::PANTALLAS, EntregablesPlanificacion::LINEAS_BASE => match (true) {
            $aprobadaEn !== null => 'control.lineas-base.index',
            $puedeGestionar => 'planificacion.aprobacion.create',
            default => null,
        }];

        $lista = $definiciones->map(function (DefinicionEntregable $definicion) use ($proyecto, $completos, $evaluacion, $pantallas) {
            $completo = (bool) ($completos[$definicion->clave] ?? false);
            $automatico = isset(self::PANTALLAS[$definicion->clave]);
            $motivo = $automatico ? $evaluacion[$definicion->clave]['motivo'] : 'Lo marca el gerente desde el detalle del proyecto.';

            return [
                'clave' => $definicion->clave,
                'nombre' => $definicion->nombre,
                'obligatorio' => $definicion->obligatorio,
                'completo' => $completo,
                'motivo' => $completo ? null : $motivo,
                'url' => match (true) {
                    ! $automatico => route('proyectos.show', $proyecto),
                    $pantallas[$definicion->clave] === null => null,
                    default => route($pantallas[$definicion->clave], $proyecto),
                },
            ];
        })->values()->all();

        return [
            'entregables' => $lista,
            'completos' => count(array_filter($lista, fn (array $entregable) => $entregable['completo'])),
            'total' => count($lista),
            'aprobadaEn' => $aprobadaEn,
        ];
    }
}
