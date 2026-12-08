<?php

namespace App\Services\Planificacion;

use App\Models\Actividad;
use App\Models\DefinicionEntregable;
use App\Models\ElementoAlcance;
use App\Models\Enums\TipoLineaBase;
use App\Models\LineaBase;
use App\Models\PartidaPresupuesto;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambio;
use App\Services\Portafolio\Fases\EntregablesDeFase;
use App\Services\Portafolio\Fases\ReferenciaEntregable;
use App\Support\Dinero;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;
use MongoDB\Driver\Exception\Exception as ExcepcionMongo;

/**
 * Aprobación de la planificación (spec 006, historia 9; FR-025 a FR-027; data-model.md → "Comprobaciones de la
 * aprobación" y lineas_base; research D-01, D-05, D-09, D-21).
 *
 * Con las seis comprobaciones correctas, guarda en una sola transacción la versión 1 de las líneas base de alcance,
 * cronograma y costo (una copia fija, con la forma que leen la spec 008 y los datos de demostración), aprueba el plan
 * y completa el entregable `planificacion.lineas_base`. La aprobación no se retira: después, las líneas base solo
 * cambian con solicitudes de cambio aprobadas (spec 008).
 */
class AprobacionPlanificacion
{
    public const MENSAJE_YA_APROBADA = 'La planificación ya está aprobada: otra persona la aprobó mientras tanto.';

    public function __construct(
        private readonly Auditoria $auditoria,
        private readonly ReglasPlanificacion $reglas,
        private readonly EntregablesPlanificacion $entregables,
        private readonly EntregablesDeFase $entregablesDeFase,
    ) {}

    /**
     * Las seis comprobaciones de FR-025, con el motivo de las que fallan.
     *
     * @return list<array{texto: string, cumple: bool, motivo: string|null}>
     */
    public function comprobaciones(Proyecto $proyecto): array
    {
        $actividades = Actividad::query()->where('proyecto_id', $proyecto->id)->orderBy('inicio_planificado')->orderBy('orden')->get();
        $sinElemento = $actividades->filter(fn (Actividad $a) => ! $a->es_hito && $a->elemento_alcance_id === null)->pluck('nombre')->all();

        return [
            self::comprobacion('El proyecto está en Planificación, sin cerrar y con la planificación sin aprobar', $this->reglas->paraPlan($proyecto)),
            self::comprobacion('Los entregables previos de la Planificación están completos', $this->entregablesPendientes($proyecto)),
            self::comprobacion('Los elementos del alcance encajan con el enfoque de desarrollo', $this->elementosQueNoEncajan($proyecto)),
            self::comprobacion('Cada actividad que no es un hito tiene su elemento del alcance', $sinElemento === [] ? null : 'Sin elemento del alcance: '.implode(', ', $sinElemento).'.'),
            self::comprobacion('Las fechas del cronograma respetan las dependencias', ReglasDependencias::incumplidas(CronogramaService::paraReglas($actividades))[0] ?? null),
            self::comprobacion('El valor planificado de las actividades es igual al presupuesto hasta la conclusión (BAC)', ResumenPresupuesto::de($proyecto)->avisoValorPlanificado()),
        ];
    }

    public function puedeAprobar(Proyecto $proyecto): bool
    {
        return collect($this->comprobaciones($proyecto))->every(fn (array $comprobacion) => $comprobacion['cumple']);
    }

    /**
     * Aprueba la planificación y crea la versión 1 de las tres líneas base (FR-026). Si dos aprobaciones llegan a la
     * vez, solo cuenta la primera (FR-027): la actualización del plan es condicional y el índice único de las líneas
     * base impide una segunda versión 1.
     *
     * @return list<LineaBase>
     */
    public function aprobar(Proyecto $proyecto): array
    {
        try {
            return $this->reglas->cambiar($proyecto->id, ReglasPlanificacion::PLAN, fn (Proyecto $proyecto) => $this->congelar($proyecto));
        } catch (ExcepcionMongo|UniqueConstraintViolationException $error) {
            // Colisión con otra aprobación simultánea: si la otra ganó, se avisa; si no, el error es otro.
            if ($this->reglas->estaAprobada($proyecto)) {
                throw ValidationException::withMessages(['aprobacion' => self::MENSAJE_YA_APROBADA]);
            }

            throw $error;
        }
    }

    /**
     * Punto de prueba: lo que pase justo antes de marcar el plan como aprobado (en los tests, otra aprobación que se
     * adelanta). En la aplicación no hace nada.
     */
    protected function antesDeMarcar(PlanProyecto $plan): void
    {
        // Sin efecto fuera de los tests.
    }

    /** @return list<LineaBase> */
    private function congelar(Proyecto $proyecto): array
    {
        $fallida = collect($this->comprobaciones($proyecto))->first(fn (array $comprobacion) => ! $comprobacion['cumple']);
        $this->reglas->exigir($fallida['motivo'] ?? null, 'aprobacion');

        $plan = PlanProyecto::query()->where('proyecto_id', $proyecto->id)->firstOrFail();
        $this->antesDeMarcar($plan);

        $momento = now();
        $actor = EntregablesDeFase::actor();
        $marcados = PlanProyecto::query()->whereKey($plan->id)->whereNull('aprobado_en')->update(['aprobado_en' => $momento, 'aprobado_por' => $actor]);
        $this->reglas->exigir($marcados === 0 ? self::MENSAJE_YA_APROBADA : null, 'aprobacion');

        $contenidos = $this->contenidos($proyecto);
        $lineas = [];
        foreach (TipoLineaBase::cases() as $tipo) {
            $lineas[] = LineaBase::query()->forceCreate([
                'proyecto_id' => $proyecto->id,
                'tipo' => $tipo,
                'version' => 1,
                'vigente' => true,
                'aprobada_en' => $momento,
                'aprobada_por' => $actor,
                'solicitud_cambio_id' => null,
                'motivo' => null,
                'contenido' => $contenidos[$tipo->value],
            ]);
        }

        $bac = $contenidos[TipoLineaBase::Costo->value]['total_centavos'];
        $this->entregablesDeFase->completar(
            $proyecto,
            EntregablesPlanificacion::LINEAS_BASE,
            'Planificación aprobada: líneas base de alcance, cronograma y costo en su versión 1.',
            new ReferenciaEntregable('Líneas base', $proyecto->id, 'Versión 1, BAC '.Dinero::formatear($bac)),
        );

        $this->auditoria->registrar(
            'planificacion.lineas_base.aprobadas',
            'Aprobación de la planificación',
            PlanService::elemento($plan, $proyecto),
            [new Cambio('aprobado_en', null, $momento->toIso8601ZuluString())],
            [
                'lineas_base' => array_map(fn (LineaBase $linea) => $linea->id, $lineas),
                'bac_centavos' => $bac,
                'elementos' => count($contenidos[TipoLineaBase::Alcance->value]['elementos']),
                'actividades' => count($contenidos[TipoLineaBase::Cronograma->value]['actividades']),
                'partidas' => count($contenidos[TipoLineaBase::Costo->value]['partidas']),
            ],
            $proyecto->id,
        );

        return $lineas;
    }

    /**
     * Instantáneas de las tres líneas base (research D-21).
     *
     * @return array<string, array<string, mixed>>
     */
    private function contenidos(Proyecto $proyecto): array
    {
        $elementos = ArbolAlcance::enOrden(ElementoAlcance::query()->where('proyecto_id', $proyecto->id)->get());
        $actividades = Actividad::query()->where('proyecto_id', $proyecto->id)->orderBy('inicio_planificado')->orderBy('orden')->orderBy('nombre')->get();
        $resumen = ResumenPresupuesto::de($proyecto);
        $partidas = collect($resumen->categorias)->flatMap(fn (array $categoria) => $categoria['partidas']);

        return [
            TipoLineaBase::Alcance->value => ['elementos' => array_map(fn (ElementoAlcance $e) => [
                'id' => $e->id, 'codigo' => $e->codigo, 'nombre' => $e->nombre, 'tipo' => $e->tipo->value,
            ], $elementos)],
            TipoLineaBase::Cronograma->value => ['actividades' => $actividades->map(fn (Actividad $a) => [
                'id' => $a->id,
                'nombre' => $a->nombre,
                'inicio' => $a->inicio_planificado->toDateString(),
                'fin' => $a->fin_planificado->toDateString(),
                'es_hito' => $a->es_hito,
                'valor_planificado_centavos' => $a->valor_planificado_centavos,
            ])->values()->all()],
            TipoLineaBase::Costo->value => [
                'partidas' => $partidas->map(fn (PartidaPresupuesto $p) => [
                    'id' => $p->id, 'categoria' => $p->categoria, 'descripcion' => $p->descripcion, 'monto_centavos' => $p->monto_centavos, 'es_reserva' => $p->es_reserva,
                ])->values()->all(),
                'total_centavos' => $resumen->bac,
            ],
        ];
    }

    private function entregablesPendientes(Proyecto $proyecto): ?string
    {
        $nombres = DefinicionEntregable::query()->whereIn('clave', EntregablesPlanificacion::CLAVES)->pluck('nombre', 'clave');
        $pendientes = [];

        foreach ($this->entregables->evaluar($proyecto) as $clave => $estado) {
            if ($clave !== EntregablesPlanificacion::LINEAS_BASE && ! $estado['cumple']) {
                $pendientes[] = ($nombres[$clave] ?? $clave)." ({$estado['motivo']})";
            }
        }

        return $pendientes === [] ? null : 'Falta: '.implode('; ', $pendientes).'.';
    }

    private function elementosQueNoEncajan(Proyecto $proyecto): ?string
    {
        $plan = PlanProyecto::query()->where('proyecto_id', $proyecto->id)->first();

        if ($plan === null) {
            return null; // Ya lo dice la comprobación de los entregables previos.
        }

        $permitidos = array_map(fn ($tipo) => $tipo->value, ArbolAlcance::tiposPermitidos($plan->enfoque));
        $fuera = ElementoAlcance::query()->where('proyecto_id', $proyecto->id)->whereNotIn('tipo', $permitidos)->orderBy('codigo')->get()
            ->map(fn (ElementoAlcance $e) => "{$e->codigo} {$e->nombre}")->all();

        return $fuera === [] ? null : 'No encajan con el enfoque '.mb_strtolower($plan->enfoque->etiqueta()).': '.implode(', ', $fuera).'.';
    }

    /** @return array{texto: string, cumple: bool, motivo: string|null} */
    private static function comprobacion(string $texto, ?string $motivo): array
    {
        return ['texto' => $texto, 'cumple' => $motivo === null, 'motivo' => $motivo];
    }
}
