<?php

namespace App\Services\Ejecucion;

use App\Models\CostoReal;
use App\Models\DefinicionEntregable;
use App\Models\EntregableProducto;
use App\Models\EntregableProyecto;
use App\Models\Enums\EstadoIncidente;
use App\Models\Enums\EstadoTarea;
use App\Models\Enums\Fase;
use App\Models\Enums\TipoLineaBase;
use App\Models\Incidente;
use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Tarea;

/**
 * Cifras de la ejecución (spec 007, FR-014, FR-023): entregables de la fase con su estado y lo que falta, totales de
 * horas y costos frente al BAC, tareas por estado, incidentes y entregables al cliente.
 */
class ResumenEjecucion
{
    /** Pantalla donde se completa cada entregable de la Ejecución. */
    public const PANTALLAS = [
        EntregablesEjecucion::TAREAS => 'ejecucion.tareas.index',
        EntregablesEjecucion::TRABAJO => 'ejecucion.trabajo.index',
        EntregablesEjecucion::INCIDENTES => 'ejecucion.incidentes.index',
        EntregablesEjecucion::ENTREGAS => 'ejecucion.entregables.index',
    ];

    public function __construct(private readonly EntregablesEjecucion $entregables) {}

    /**
     * @return array{entregables: list<array{clave: string, nombre: string, obligatorio: bool, completo: bool, motivo: string|null, url: string}>, completos: int, total: int}
     */
    public function entregables(Proyecto $proyecto): array
    {
        $definiciones = DefinicionEntregable::query()->where('fase', Fase::Ejecucion->value)->where('activo', true)->orderBy('orden')->get();
        $completos = EntregableProyecto::query()->where('proyecto_id', $proyecto->id)->where('fase', Fase::Ejecucion->value)->pluck('completado', 'clave');
        $evaluacion = $this->entregables->evaluar($proyecto);

        $lista = $definiciones->map(function (DefinicionEntregable $definicion) use ($proyecto, $completos, $evaluacion) {
            $completo = (bool) ($completos[$definicion->clave] ?? false);
            $pantalla = self::PANTALLAS[$definicion->clave] ?? null;
            $motivo = $pantalla === null ? 'Lo marca el gerente desde el detalle del proyecto.' : $evaluacion[$definicion->clave]['motivo'];

            return [
                'clave' => $definicion->clave,
                'nombre' => $definicion->nombre,
                'obligatorio' => $definicion->obligatorio,
                'completo' => $completo,
                'motivo' => $completo ? null : $motivo,
                'url' => route($pantalla ?? 'proyectos.show', $proyecto),
            ];
        })->values()->all();

        return [
            'entregables' => $lista,
            'completos' => count(array_filter($lista, fn (array $entregable) => $entregable['completo'])),
            'total' => count($lista),
        ];
    }

    /**
     * Totales del registro de trabajo (FR-014). El costo real es el AC del valor ganado (spec 008).
     *
     * @return array{horas: float, costoHoras: int, otrosCostos: int, costoReal: int, bac: int|null}
     */
    public function trabajo(Proyecto $proyecto): array
    {
        $horas = RegistroHoras::query()->where('proyecto_id', $proyecto->id)->get(['horas', 'costo_centavos']);
        $otros = (int) CostoReal::query()->where('proyecto_id', $proyecto->id)->sum('monto_centavos');
        $costoHoras = (int) $horas->sum('costo_centavos');
        $linea = LineaBase::query()->where('proyecto_id', $proyecto->id)->where('tipo', TipoLineaBase::Costo->value)->where('vigente', true)->first();

        return [
            'horas' => round((float) $horas->sum('horas'), 2),
            'costoHoras' => $costoHoras,
            'otrosCostos' => $otros,
            'costoReal' => $costoHoras + $otros,
            'bac' => $linea === null ? null : (int) ($linea->contenido['total_centavos'] ?? 0),
        ];
    }

    /**
     * @return array{tareas: array<string, int>, incidentesAbiertos: int, incidentesCliente: int, entregables: array<string, int>}
     */
    public function cifras(Proyecto $proyecto): array
    {
        $tareas = array_fill_keys(array_map(fn (EstadoTarea $estado) => $estado->value, EstadoTarea::cases()), 0);
        foreach (Tarea::query()->where('proyecto_id', $proyecto->id)->get(['estado']) as $tarea) {
            $tareas[$tarea->estado->value]++;
        }

        $entregables = [];
        foreach (EntregableProducto::query()->where('proyecto_id', $proyecto->id)->get(['estado']) as $entregable) {
            $entregables[$entregable->estado->value] = ($entregables[$entregable->estado->value] ?? 0) + 1;
        }

        $abiertos = Incidente::query()->where('proyecto_id', $proyecto->id)
            ->whereIn('estado', [EstadoIncidente::Abierto->value, EstadoIncidente::EnProceso->value]);

        return [
            'tareas' => $tareas,
            'incidentesAbiertos' => (clone $abiertos)->count(),
            'incidentesCliente' => $abiertos->where('reportado_por_cliente', true)->count(),
            'entregables' => $entregables,
        ];
    }
}
