<?php

namespace App\Services\Cierre;

use App\Models\Enums\Fase;
use App\Models\Proyecto;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cuándo se puede preparar el cierre (spec 009, FR-001, FR-002; research D-06).
 *
 * Reglas del estado del proyecto, no de acceso (de eso se encargan los Gates `proyecto.*` de la 002). `cambiar()` es la
 * transacción común de todos los cambios del cierre: relee el proyecto, comprueba el impedimento, hace el cambio y
 * reabre los entregables del Cierre cuya condición ya no se cumple (FR-003; research D-04).
 */
class ReglasCierre
{
    public const CAMPO = 'cierre';

    public const MENSAJE_CERRADO = 'El proyecto está cerrado: el cierre solo se puede consultar.';

    public const MENSAJE_PAUSA = 'El proyecto está en pausa: el cierre se puede consultar, pero no preparar ni aprobar hasta reanudarlo.';

    public function __construct(private readonly EntregablesCierre $entregables) {}

    public function impedimento(Proyecto $proyecto): ?string
    {
        return match (true) {
            $proyecto->estaCerrado() => self::MENSAJE_CERRADO,
            $proyecto->fase !== Fase::Cierre => "El proyecto está en la fase de {$proyecto->fase->etiqueta()}: el cierre se prepara en la fase de Cierre.",
            $proyecto->estaEnPausa() => self::MENSAJE_PAUSA,
            default => null,
        };
    }

    /** Lanza el motivo como error de validación del campo indicado, si lo hay. */
    public function exigir(?string $impedimento, string $campo = self::CAMPO): void
    {
        if ($impedimento !== null) {
            throw ValidationException::withMessages([$campo => $impedimento]);
        }
    }

    /**
     * Ejecuta un cambio en una transacción de MongoDB (FR-002) con el proyecto releído dentro de ella y reabre los
     * entregables que ya no se cumplen (FR-003). Si algo falla, no queda nada.
     *
     * @template T
     *
     * @param  Closure(Proyecto): T  $operacion
     * @return T
     */
    public function cambiar(string $proyectoId, Closure $operacion): mixed
    {
        return DB::connection('mongodb')->transaction(function () use ($proyectoId, $operacion) {
            $proyecto = Proyecto::query()->whereKey($proyectoId)->firstOrFail();
            $this->exigir($this->impedimento($proyecto));

            $resultado = $operacion($proyecto);
            $this->entregables->sincronizar($proyecto);

            return $resultado;
        });
    }
}
