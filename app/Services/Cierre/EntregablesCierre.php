<?php

namespace App\Services\Cierre;

use App\Models\EntregableProyecto;
use App\Models\Proyecto;
use App\Services\Portafolio\Fases\EntregablesDeFase;
use App\Services\Portafolio\Fases\ReferenciaEntregable;

/**
 * Los tres entregables de la fase de Cierre (spec 009, FR-003; data-model.md; research D-04).
 *
 * Se completan con el acto que los cumple (la aceptación formal, la aprobación del informe y la consolidación de las
 * lecciones), que son actos registrados y no estados: por eso `sincronizar()` solo reabre, con el motivo, los que ya no
 * se cumplen. Usa `EntregablesDeFase` (spec 003) dentro de la transacción de quien llama.
 */
class EntregablesCierre
{
    public function __construct(
        private readonly EntregablesDeFase $entregables,
        private readonly CondicionesCierre $condiciones,
    ) {}

    public function completar(Proyecto $proyecto, string $clave, string $comentario, ReferenciaEntregable $referencia): void
    {
        $this->entregables->completar($proyecto, $clave, $comentario, $referencia);
    }

    public function reabrir(Proyecto $proyecto, string $clave, string $motivo): void
    {
        $this->entregables->reabrir($proyecto, $clave, $motivo);
    }

    /** Registro del entregable de fase `clave` del proyecto (completo o reabierto), o null si nunca se completó. */
    public static function registro(Proyecto $proyecto, string $clave): ?EntregableProyecto
    {
        return EntregableProyecto::query()->where('proyecto_id', $proyecto->id)->where('clave', $clave)->first();
    }

    /** Reabre los entregables del Cierre completos cuya condición ya no se cumple. Idempotente. */
    public function sincronizar(Proyecto $proyecto): void
    {
        $completos = EntregableProyecto::query()->where('proyecto_id', $proyecto->id)
            ->whereIn('clave', CondicionesCierre::CLAVES)->where('completado', true)->pluck('clave')->all();

        foreach ($this->condiciones->motivos($proyecto) as $clave => $motivo) {
            if ($motivo !== null && in_array($clave, $completos, true)) {
                $this->entregables->reabrir($proyecto, $clave, $motivo);
            }
        }
    }
}
