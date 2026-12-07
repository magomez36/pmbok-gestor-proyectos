<?php

namespace App\Services\Planificacion;

use App\Models\Actividad;
use App\Models\AsignacionRaci;
use App\Models\Comunicacion;
use App\Models\ElementoAlcance;
use App\Models\EntregableProyecto;
use App\Models\LineaBase;
use App\Models\PartidaPresupuesto;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\Riesgo;
use App\Services\Portafolio\Fases\EntregablesDeFase;
use App\Services\Portafolio\Fases\ReferenciaEntregable;
use App\Support\Dinero;

/**
 * Reglas de los nueve entregables de la fase de Planificación (spec 006, FR-003; data-model.md → "Entregables de la
 * fase de Planificación"; research D-08).
 *
 * `evaluar()` dice, para cada uno, si se cumple y por qué no. `sincronizar()` completa o reabre los ocho primeros con
 * `EntregablesDeFase` (spec 003) cuando cambia su estado; se llama al final de cada cambio, dentro de su transacción,
 * así ninguna regla se olvida (por ejemplo, la RACI que deja de estar completa al añadir un elemento de primer nivel).
 * El de las líneas base solo lo completa la aprobación (`AprobacionPlanificacion`).
 */
class EntregablesPlanificacion
{
    public const ENFOQUE = 'planificacion.enfoque_desarrollo';

    public const ALCANCE = 'planificacion.alcance';

    public const CRONOGRAMA = 'planificacion.cronograma';

    public const PRESUPUESTO = 'planificacion.presupuesto';

    public const RACI = 'planificacion.matriz_raci';

    public const RIESGOS = 'planificacion.registro_riesgos';

    public const COMUNICACIONES = 'planificacion.plan_comunicaciones';

    public const CRITERIOS = 'planificacion.criterios_calidad';

    public const LINEAS_BASE = 'planificacion.lineas_base';

    /** En el orden del catálogo inicial de la 003. */
    public const CLAVES = [self::ENFOQUE, self::ALCANCE, self::CRONOGRAMA, self::PRESUPUESTO, self::RACI, self::RIESGOS, self::COMUNICACIONES, self::CRITERIOS, self::LINEAS_BASE];

    public const SIN_ENFOQUE = 'Falta elegir el enfoque de desarrollo.';

    public const SIN_APROBAR = 'Falta aprobar la planificación.';

    public function __construct(private readonly EntregablesDeFase $entregables) {}

    /**
     * @return array<string, array{cumple: bool, motivo: string|null, comentario: string, referencia: ReferenciaEntregable}>
     */
    public function evaluar(Proyecto $proyecto): array
    {
        $plan = PlanProyecto::query()->where('proyecto_id', $proyecto->id)->first();

        return [
            self::ENFOQUE => $this->enfoque($proyecto, $plan),
            self::ALCANCE => $this->alcance($proyecto),
            self::CRONOGRAMA => $this->cronograma($proyecto),
            self::PRESUPUESTO => $this->presupuesto($proyecto),
            self::RACI => $this->raci($proyecto),
            self::RIESGOS => $this->contados($proyecto, Riesgo::query()->where('proyecto_id', $proyecto->id)->count(), 'Todavía no hay riesgos registrados.', 'Registro de riesgos', 'riesgo', 'riesgos'),
            self::COMUNICACIONES => $this->contados($proyecto, Comunicacion::query()->where('proyecto_id', $proyecto->id)->count(), 'Todavía no hay comunicaciones en el plan.', 'Plan de comunicaciones', 'comunicación', 'comunicaciones'),
            self::CRITERIOS => $this->criterios($proyecto, $plan),
            self::LINEAS_BASE => $this->lineasBase($proyecto),
        ];
    }

    /** Completa o reabre los ocho entregables previos a la aprobación según su regla. Idempotente. */
    public function sincronizar(Proyecto $proyecto): void
    {
        $completos = EntregableProyecto::query()->where('proyecto_id', $proyecto->id)->whereIn('clave', self::CLAVES)
            ->pluck('completado', 'clave');

        foreach ($this->evaluar($proyecto) as $clave => $estado) {
            if ($clave === self::LINEAS_BASE) {
                continue;
            }

            $completo = (bool) ($completos[$clave] ?? false);

            if ($estado['cumple'] && ! $completo) {
                $this->entregables->completar($proyecto, $clave, $estado['comentario'], $estado['referencia']);
            } elseif (! $estado['cumple'] && $completo) {
                $this->entregables->reabrir($proyecto, $clave, (string) $estado['motivo']);
            }
        }
    }

    public static function plural(int $cantidad, string $singular, string $plural): string
    {
        return $cantidad.' '.($cantidad === 1 ? $singular : $plural);
    }

    /** @return array{cumple: bool, motivo: string|null, comentario: string, referencia: ReferenciaEntregable} */
    private static function estado(?string $motivo, string $comentario, ReferenciaEntregable $referencia): array
    {
        return ['cumple' => $motivo === null, 'motivo' => $motivo, 'comentario' => $comentario, 'referencia' => $referencia];
    }

    /** @return array{cumple: bool, motivo: string|null, comentario: string, referencia: ReferenciaEntregable} */
    private function enfoque(Proyecto $proyecto, ?PlanProyecto $plan): array
    {
        $etiqueta = $plan?->enfoque?->etiqueta() ?? '';
        $hecho = $plan !== null && $etiqueta !== '' && trim((string) $plan->justificacion_enfoque) !== '';

        return self::estado($hecho ? null : self::SIN_ENFOQUE, "Enfoque {$etiqueta}.", new ReferenciaEntregable('Plan del proyecto', $plan->id ?? $proyecto->id, "Enfoque {$etiqueta}"));
    }

    /** @return array{cumple: bool, motivo: string|null, comentario: string, referencia: ReferenciaEntregable} */
    private function alcance(Proyecto $proyecto): array
    {
        return $this->contados($proyecto, ElementoAlcance::query()->where('proyecto_id', $proyecto->id)->count(), 'Todavía no hay elementos del alcance.', 'Alcance', 'elemento', 'elementos');
    }

    /** @return array{cumple: bool, motivo: string|null, comentario: string, referencia: ReferenciaEntregable} */
    private function cronograma(Proyecto $proyecto): array
    {
        $actividades = Actividad::query()->where('proyecto_id', $proyecto->id)->count();
        $hitos = Actividad::query()->where('proyecto_id', $proyecto->id)->where('es_hito', true)->count();
        $textoActividades = self::plural($actividades, 'actividad', 'actividades');
        $textoHitos = self::plural($hitos, 'hito', 'hitos');

        $motivo = match (true) {
            $actividades === 0 => 'Falta al menos una actividad.',
            $hitos === 0 => 'Falta al menos un hito.',
            default => null,
        };

        return self::estado($motivo, "Cronograma con {$textoActividades} y {$textoHitos}.", new ReferenciaEntregable('Cronograma', $proyecto->id, "{$textoActividades}, {$textoHitos}"));
    }

    /** @return array{cumple: bool, motivo: string|null, comentario: string, referencia: ReferenciaEntregable} */
    private function presupuesto(Proyecto $proyecto): array
    {
        $partidas = PartidaPresupuesto::query()->where('proyecto_id', $proyecto->id)->where('es_reserva', false)->get(['monto_centavos']);
        $bac = Dinero::formatear((int) $partidas->sum('monto_centavos'));
        $texto = self::plural($partidas->count(), 'partida', 'partidas');

        return self::estado(
            $partidas->isEmpty() ? 'Falta al menos una partida que no sea de reserva.' : null,
            "Presupuesto con {$texto}; BAC {$bac}.",
            new ReferenciaEntregable('Presupuesto', $proyecto->id, "BAC {$bac}"),
        );
    }

    /** @return array{cumple: bool, motivo: string|null, comentario: string, referencia: ReferenciaEntregable} */
    private function raci(Proyecto $proyecto): array
    {
        $filas = ElementoAlcance::query()->where('proyecto_id', $proyecto->id)->whereNull('padre_id')->orderBy('orden')->orderBy('codigo')->get(['codigo', 'nombre']);
        $roles = AsignacionRaci::query()->where('proyecto_id', $proyecto->id)->get(['elemento_alcance_id', 'rol'])->groupBy('elemento_alcance_id');

        $faltan = [];
        foreach ($filas as $fila) {
            $faltante = ReglaRaci::faltante($roles->get($fila->id, collect())->pluck('rol'));
            if ($faltante !== null) {
                $faltan[] = "{$fila->codigo} {$fila->nombre} ({$faltante})";
            }
        }

        $motivo = match (true) {
            $filas->isEmpty() => 'Todavía no hay elementos de primer nivel en el alcance.',
            $faltan !== [] => 'Faltan roles en: '.implode('; ', $faltan).'.',
            default => null,
        };
        $texto = self::plural($filas->count(), 'elemento de primer nivel', 'elementos de primer nivel');

        return self::estado($motivo, "Matriz RACI completa en {$texto}.", new ReferenciaEntregable('Matriz RACI', $proyecto->id, $texto));
    }

    /** @return array{cumple: bool, motivo: string|null, comentario: string, referencia: ReferenciaEntregable} */
    private function criterios(Proyecto $proyecto, ?PlanProyecto $plan): array
    {
        $calidad = count($plan->criterios_calidad ?? []);
        $aceptacion = count($plan->criterios_aceptacion ?? []);

        $motivo = match (true) {
            $plan === null => self::SIN_ENFOQUE,
            $calidad === 0 => 'Falta al menos un criterio de calidad.',
            $aceptacion === 0 => 'Falta al menos un criterio de aceptación.',
            default => null,
        };
        $texto = self::plural($calidad, 'criterio de calidad', 'criterios de calidad').' y '.self::plural($aceptacion, 'de aceptación', 'de aceptación');

        return self::estado($motivo, ucfirst($texto).'.', new ReferenciaEntregable('Plan del proyecto', $plan->id ?? $proyecto->id, $texto));
    }

    /** @return array{cumple: bool, motivo: string|null, comentario: string, referencia: ReferenciaEntregable} */
    private function lineasBase(Proyecto $proyecto): array
    {
        $tipos = LineaBase::query()->where('proyecto_id', $proyecto->id)->where('version', 1)->get(['tipo'])
            ->map(fn (LineaBase $linea) => $linea->tipo->value)->unique()->count();

        return self::estado($tipos === 3 ? null : self::SIN_APROBAR, 'Líneas base de alcance, cronograma y costo aprobadas.', new ReferenciaEntregable('Líneas base', $proyecto->id, 'Versión 1'));
    }

    /** @return array{cumple: bool, motivo: string|null, comentario: string, referencia: ReferenciaEntregable} */
    private function contados(Proyecto $proyecto, int $cantidad, string $motivo, string $tipo, string $singular, string $plural): array
    {
        $texto = self::plural($cantidad, $singular, $plural);

        return self::estado($cantidad === 0 ? $motivo : null, "{$tipo} con {$texto}.", new ReferenciaEntregable($tipo, $proyecto->id, $texto));
    }
}
