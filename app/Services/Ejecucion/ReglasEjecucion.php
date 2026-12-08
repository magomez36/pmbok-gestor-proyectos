<?php

namespace App\Services\Ejecucion;

use App\Models\Enums\Fase;
use App\Models\Proyecto;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Cuándo se puede registrar cada parte de la ejecución (spec 007, FR-001; research D-01, D-07).
 *
 * Reglas del estado del proyecto, no de acceso (de eso se encargan los Gates `proyecto.*` de la 002). `cambiar()` es la
 * transacción común de todos los cambios: relee el proyecto, comprueba el impedimento, hace el cambio y sincroniza los
 * entregables de la fase de Ejecución.
 */
class ReglasEjecucion
{
    /** Tareas, horas, costos e hitos. */
    public const TRABAJO = 'trabajo';

    /** Incidentes y entregables al cliente. */
    public const ENTREGA = 'entrega';

    public const CAMPO = 'ejecucion';

    public const MENSAJE_CERRADO = 'El proyecto está cerrado: la ejecución solo se puede consultar.';

    /** @var array<string, array{fases: list<Fase>, que: string, cuando: string}> */
    private const GRUPOS = [
        self::TRABAJO => [
            'fases' => [Fase::Ejecucion, Fase::SeguimientoControl],
            'que' => 'las tareas, las horas, los costos y los hitos',
            'cuando' => 'Ejecución y de Seguimiento y control',
        ],
        self::ENTREGA => [
            'fases' => [Fase::Ejecucion, Fase::SeguimientoControl, Fase::Cierre],
            'que' => 'los incidentes y los entregables al cliente',
            'cuando' => 'Ejecución, Seguimiento y control y Cierre',
        ],
    ];

    public function __construct(private readonly EntregablesEjecucion $entregables) {}

    public function impedimento(Proyecto $proyecto, string $grupo): ?string
    {
        $reglas = self::GRUPOS[$grupo] ?? throw new InvalidArgumentException("Grupo de reglas desconocido: {$grupo}.");

        return match (true) {
            $proyecto->estaCerrado() => self::MENSAJE_CERRADO,
            ! in_array($proyecto->fase, $reglas['fases'], true) => "El proyecto está en la fase de {$proyecto->fase->etiqueta()}: {$reglas['que']} se registran en las fases de {$reglas['cuando']}.",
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
     * Ejecuta un cambio en una transacción de MongoDB (FR-002) con el proyecto releído dentro de ella y sincroniza los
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
