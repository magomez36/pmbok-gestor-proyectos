<?php

namespace App\Services\Cierre;

use App\Models\Proyecto;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambio;
use App\Services\Planificacion\EntregablesPlanificacion;
use App\Services\Portafolio\Fases\ReferenciaEntregable;
use App\Services\Portafolio\GestionProyectosService;
use Carbon\CarbonImmutable;

/**
 * Aceptación formal de todos los entregables (spec 009, historia 1; FR-004, FR-005; research D-11).
 *
 * No hay un modelo de aceptación en los contratos: queda en la bitácora (`cierre.aceptacion.registrada`, con todos sus
 * datos) y el entregable de fase `cierre.aceptacion_entregables` apunta a esa entrada inmutable.
 */
class AceptacionFormal
{
    public function __construct(
        private readonly ReglasCierre $reglas,
        private readonly CondicionesCierre $condiciones,
        private readonly EntregablesCierre $entregables,
        private readonly Auditoria $auditoria,
    ) {}

    /** @param  array{aceptado_por: string, rol: string, fecha: string, comentario: string}  $datos */
    public function registrar(Proyecto $proyecto, array $datos): void
    {
        $this->reglas->cambiar($proyecto->id, function (Proyecto $proyecto) use ($datos) {
            $aceptacion = $this->condiciones->aceptacion($proyecto);
            $this->reglas->exigir($aceptacion['motivo']);

            $nombres = $aceptacion['entregables']->pluck('nombre')->all();
            $entrada = $this->auditoria->registrar(
                'cierre.aceptacion.registrada',
                'Aceptación formal de los entregables',
                GestionProyectosService::elemento($proyecto),
                [
                    ...array_map(fn (string $campo) => new Cambio($campo, null, $datos[$campo]), ['aceptado_por', 'rol', 'fecha', 'comentario']),
                    new Cambio('entregables', null, implode(', ', $nombres)),
                ],
                [...$datos, 'entregables' => $nombres],
                $proyecto->id,
            );

            $fecha = CarbonImmutable::createFromFormat('!Y-m-d', $datos['fecha'])?->format('d/m/Y') ?? $datos['fecha'];
            $descripcion = "Aceptada por {$datos['aceptado_por']} ({$datos['rol']}) el {$fecha}: "
                .EntregablesPlanificacion::plural(count($nombres), 'entregable', 'entregables').'.';

            $this->entregables->completar($proyecto, CondicionesCierre::ACEPTACION, $datos['comentario'], new ReferenciaEntregable('Aceptación formal', $entrada->id, $descripcion));
        });
    }
}
