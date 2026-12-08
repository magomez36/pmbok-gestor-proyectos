<?php

namespace App\Services\Planificacion;

use App\Models\Enums\Fase;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Cuándo se puede cambiar cada parte de la planificación (spec 006, FR-001, FR-028; research D-01, D-07).
 *
 * Son reglas del estado del proyecto, no de acceso (de eso se encargan los Gates `proyecto.*` de la 002).
 * Devuelven el motivo que impide el cambio, o null: los servicios lo lanzan, los controladores redirigen con él
 * y las vistas ocultan las acciones. `cambiar()` es la transacción común de todos los cambios (D-08).
 */
class ReglasPlanificacion
{
    /** Enfoque, alcance, cronograma, presupuesto y criterios: lo que congela la aprobación. */
    public const PLAN = 'plan';

    /** Equipo, RACI, riesgos y comunicaciones: se mantienen mientras dure el proyecto. */
    public const VIVO = 'vivo';

    public const CAMPO = 'planificacion';

    public const MENSAJE_CERRADO = 'El proyecto está cerrado: la planificación solo se puede consultar.';

    public const MENSAJE_APROBADA = 'La planificación está aprobada: el alcance, el cronograma, el presupuesto, el enfoque y los criterios solo cambian con una solicitud de cambio aprobada.';

    public function __construct(private readonly EntregablesPlanificacion $entregables) {}

    public function paraPlan(Proyecto $proyecto): ?string
    {
        return match (true) {
            $proyecto->estaCerrado() => self::MENSAJE_CERRADO,
            $this->estaAprobada($proyecto) => self::MENSAJE_APROBADA,
            $proyecto->fase !== Fase::Planificacion => "El proyecto está en la fase de {$proyecto->fase->etiqueta()}: el enfoque, el alcance, el cronograma, el presupuesto y los criterios solo se cambian en la fase de Planificación.",
            default => null,
        };
    }

    public function paraVivo(Proyecto $proyecto): ?string
    {
        return $proyecto->estaCerrado() ? self::MENSAJE_CERRADO : null;
    }

    public function impedimento(Proyecto $proyecto, string $grupo): ?string
    {
        return match ($grupo) {
            self::PLAN => $this->paraPlan($proyecto),
            self::VIVO => $this->paraVivo($proyecto),
            default => throw new InvalidArgumentException("Grupo de reglas desconocido: {$grupo}."),
        };
    }

    public function estaAprobada(Proyecto $proyecto): bool
    {
        return PlanProyecto::query()->where('proyecto_id', $proyecto->id)->whereNotNull('aprobado_en')->exists();
    }

    /** Lanza el motivo como error de validación del campo `planificacion`, si lo hay. */
    public function exigir(?string $impedimento, string $campo = self::CAMPO): void
    {
        if ($impedimento !== null) {
            throw ValidationException::withMessages([$campo => $impedimento]);
        }
    }

    /**
     * Ejecuta un cambio en una transacción de MongoDB (FR-002): relee el proyecto dentro de ella (pudo cerrarse o
     * cambiar de fase en otra pestaña), comprueba el impedimento del grupo, hace el cambio y sincroniza los
     * entregables de la fase (FR-003). Si algo falla, no queda nada.
     *
     * @template T
     *
     * @param  Closure(Proyecto): T  $operacion
     * @return T
     */
    public function cambiar(string $proyectoId, string $grupo, Closure $operacion): mixed
    {
        return DB::connection('mongodb')->transaction(function () use ($proyectoId, $grupo, $operacion) {
            $proyecto = Proyecto::query()->whereKey($proyectoId)->firstOrFail();
            $this->exigir($this->impedimento($proyecto, $grupo));

            $resultado = $operacion($proyecto);
            $this->entregables->sincronizar($proyecto);

            return $resultado;
        });
    }
}
