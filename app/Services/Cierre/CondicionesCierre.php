<?php

namespace App\Services\Cierre;

use App\Models\EntregableProducto;
use App\Models\Enums\EstadoEntregableProducto;
use App\Models\Enums\EstadoSolicitudCambio;
use App\Models\InformeCierre;
use App\Models\LeccionAprendida;
use App\Models\Proyecto;
use App\Models\SolicitudCambio;
use App\Services\Planificacion\EntregablesPlanificacion;
use Illuminate\Support\Collection;

/**
 * Condiciones vigentes de los tres entregables del Cierre (spec 009, FR-003, FR-004, FR-012; data-model.md →
 * Entregables del Cierre; research D-04). Solo lee: los entregables al cliente son de la 007, las solicitudes de
 * cambio y las lecciones de la 008.
 */
class CondicionesCierre
{
    public const ACEPTACION = 'cierre.aceptacion_entregables';

    public const INFORME = 'cierre.informe_final';

    public const LECCIONES = 'cierre.lecciones_aprendidas';

    /** En el orden del catálogo inicial de la 003. */
    public const CLAVES = [self::ACEPTACION, self::INFORME, self::LECCIONES];

    /** Solicitudes de cambio que impiden cerrar: las que aún no están decididas. */
    public const SOLICITUDES_PENDIENTES = [EstadoSolicitudCambio::Registrada, EstadoSolicitudCambio::EnAnalisis];

    /**
     * Motivo por el que no se cumple cada entregable del Cierre, o null si se cumple.
     *
     * @return array<string, string|null>
     */
    public function motivos(Proyecto $proyecto): array
    {
        return [
            self::ACEPTACION => $this->aceptacion($proyecto)['motivo'],
            self::INFORME => $this->motivoInforme($proyecto),
            self::LECCIONES => $this->motivoLecciones($proyecto),
        ];
    }

    /**
     * Entregables al cliente, los que faltan por aceptar y las solicitudes de cambio pendientes (FR-004).
     *
     * @return array{entregables: Collection<int, EntregableProducto>, sinAceptar: Collection<int, EntregableProducto>, solicitudes: Collection<int, SolicitudCambio>, motivo: string|null}
     */
    public function aceptacion(Proyecto $proyecto): array
    {
        $entregables = EntregableProducto::query()->where('proyecto_id', $proyecto->id)->orderBy('nombre')->get();
        $sinAceptar = $entregables->reject(fn (EntregableProducto $e) => $e->estado === EstadoEntregableProducto::Aceptado)->values();
        $solicitudes = SolicitudCambio::query()->where('proyecto_id', $proyecto->id)
            ->whereIn('estado', array_map(fn (EstadoSolicitudCambio $e) => $e->value, self::SOLICITUDES_PENDIENTES))
            ->orderBy('codigo')->get();

        $motivos = [];
        if ($entregables->isEmpty()) {
            $motivos[] = 'Todavía no hay entregables al cliente: hace falta al menos uno aceptado.';
        }
        if ($sinAceptar->isNotEmpty()) {
            $motivos[] = 'Hay '.EntregablesPlanificacion::plural($sinAceptar->count(), 'entregable', 'entregables').' sin aceptar: '.$sinAceptar->pluck('nombre')->implode(', ').'.';
        }
        if ($solicitudes->isNotEmpty()) {
            $motivos[] = 'Hay '.EntregablesPlanificacion::plural($solicitudes->count(), 'solicitud de cambio pendiente', 'solicitudes de cambio pendientes').': '.$solicitudes->pluck('codigo')->implode(', ').'.';
        }

        return [
            'entregables' => $entregables,
            'sinAceptar' => $sinAceptar,
            'solicitudes' => $solicitudes,
            'motivo' => $motivos === [] ? null : implode(' ', $motivos),
        ];
    }

    public function motivoInforme(Proyecto $proyecto): ?string
    {
        $informe = InformeCierre::query()->where('proyecto_id', $proyecto->id)->first();

        return match (true) {
            $informe === null => 'Todavía no hay informe final.',
            $informe->aprobado_en === null => 'El informe final no está aprobado.',
            default => null,
        };
    }

    public function motivoLecciones(Proyecto $proyecto): ?string
    {
        $total = LeccionAprendida::query()->where('proyecto_id', $proyecto->id)->count();
        $sinConsolidar = LeccionAprendida::query()->where('proyecto_id', $proyecto->id)->where('consolidada', false)->count();

        return match (true) {
            $total === 0 => 'Todavía no hay lecciones aprendidas.',
            $sinConsolidar > 0 => 'Hay '.EntregablesPlanificacion::plural($sinConsolidar, 'lección', 'lecciones').' sin consolidar.',
            default => null,
        };
    }
}
