<?php

namespace App\Services\Cierre;

use App\Contracts\Indicadores\ServicioIndicadores;
use App\Models\Actividad;
use App\Models\ElementoAlcance;
use App\Models\Enums\TipoLineaBase;
use App\Models\InformeCierre;
use App\Models\LineaBase;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambio;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use App\Services\Ejecucion\Hoy;
use App\Services\Portafolio\Fases\EntregablesDeFase;
use App\Services\Portafolio\Fases\ReferenciaEntregable;
use Carbon\CarbonImmutable;
use MongoDB\BSON\UTCDateTime;

/**
 * Informe final frente a las líneas base (spec 009, historia 2; FR-006, FR-007, FR-008; research D-07, D-13).
 *
 * Lee las líneas base vigentes (006, con los cambios aprobados de la 008), las actividades (avance y fechas reales de la
 * 007) y el valor ganado de `ServicioIndicadores` (008) a la fecha de hoy. Al guardar y al aprobar guarda una foto de la
 * comparación; una vez aprobado queda fijado hasta que se reabre.
 */
class InformeService
{
    public const DIMENSIONES = ['alcance', 'cronograma', 'costo', 'calidad'];

    public const MENSAJE_SIN_INFORME = 'Guarda el informe final antes de aprobarlo.';

    public const MENSAJE_APROBADO = 'El informe final está aprobado: reábrelo para corregirlo.';

    public const MENSAJE_YA_APROBADO = 'El informe final ya está aprobado.';

    public const MENSAJE_NO_APROBADO = 'El informe final no está aprobado.';

    public const MOTIVO_REAPERTURA = 'El informe final se reabrió para corregirlo.';

    public function __construct(
        private readonly ReglasCierre $reglas,
        private readonly EntregablesCierre $entregables,
        private readonly ServicioIndicadores $indicadores,
        private readonly Auditoria $auditoria,
    ) {}

    public function de(Proyecto $proyecto): ?InformeCierre
    {
        return InformeCierre::query()->where('proyecto_id', $proyecto->id)->first();
    }

    /**
     * Comparación calculada ahora con la evaluación de la calidad y los comentarios del gerente.
     *
     * @param  list<int>  $cumplidos
     * @param  array<string, string|null>  $comentarios  por dimensión
     * @return array<string, array<string, mixed>>
     */
    public function comparacion(Proyecto $proyecto, array $cumplidos, array $comentarios): array
    {
        $vigentes = LineaBase::query()->where('proyecto_id', $proyecto->id)->where('vigente', true)->get()->keyBy(fn (LineaBase $l) => $l->tipo->value);
        $actividades = Actividad::query()->where('proyecto_id', $proyecto->id)->get()->map(fn (Actividad $a) => [
            'id' => $a->id,
            'elemento_alcance_id' => $a->elemento_alcance_id,
            'es_hito' => $a->es_hito,
            'porcentaje_avance' => $a->porcentaje_avance,
            'fin_real' => $a->fin_real?->toDateString(),
            'hito_cumplido_en' => $a->hito_cumplido_en?->toDateString(),
        ])->values()->all();
        $padres = ElementoAlcance::query()->where('proyecto_id', $proyecto->id)->whereNotNull('padre_id')->pluck('padre_id')->unique()->values()->all();
        $criterios = self::criteriosDe($proyecto);

        $comparacion = [
            'alcance' => ComparacionCierre::alcance($vigentes->get(TipoLineaBase::Alcance->value)?->contenido['elementos'] ?? null, $padres, $actividades),
            'cronograma' => ComparacionCierre::cronograma($vigentes->get(TipoLineaBase::Cronograma->value)?->contenido['actividades'] ?? null, $actividades),
            'costo' => ComparacionCierre::costo($this->indicadores->valorGanado($proyecto, Hoy::dia())),
            'calidad' => ComparacionCierre::calidad($criterios, $cumplidos),
        ];

        foreach (self::DIMENSIONES as $dimension) {
            $comparacion[$dimension]['comentario'] = self::texto($comentarios[$dimension] ?? null);
        }

        return $comparacion;
    }

    /**
     * Comparación que se muestra: la guardada si el informe está aprobado; si no, la de ahora con lo que escribió el
     * gerente.
     *
     * @return array<string, array<string, mixed>>
     */
    public function comparacionVisible(Proyecto $proyecto, ?InformeCierre $informe): array
    {
        if ($informe?->aprobado_en !== null) {
            return $informe->comparacion;
        }

        return $this->comparacion($proyecto, self::cumplidosDe($informe), self::comentariosDe($informe));
    }

    /**
     * Alta o edición del informe (FR-007).
     *
     * @param  array{resumen: string, conclusiones: string, comentarios: array<string, string|null>, cumplidos: list<int>}  $datos
     */
    public function guardar(Proyecto $proyecto, array $datos): void
    {
        $this->reglas->cambiar($proyecto->id, function (Proyecto $proyecto) use ($datos) {
            $informe = InformeCierre::query()->firstOrNew(['proyecto_id' => $proyecto->id]);
            $this->reglas->exigir($informe->aprobado_en === null ? null : self::MENSAJE_APROBADO);

            $esNuevo = ! $informe->exists;
            $antes = $esNuevo ? [] : self::resumenAuditable($informe);
            $informe->fill([
                'resumen' => $datos['resumen'],
                'conclusiones' => $datos['conclusiones'],
                'comparacion' => $this->comparacion($proyecto, $datos['cumplidos'], $datos['comentarios']),
            ])->save();

            $this->auditoria->registrar(
                'cierre.informe.guardado',
                $esNuevo ? 'Alta del informe final' : 'Edición del informe final',
                self::elemento($proyecto, $informe),
                Cambios::entre($antes, self::resumenAuditable($informe)),
                [],
                $proyecto->id,
            );
        });
    }

    /** Aprueba el informe: recalcula la comparación y lo fija (FR-008). Solo cuenta la primera aprobación. */
    public function aprobar(Proyecto $proyecto): void
    {
        $this->reglas->cambiar($proyecto->id, function (Proyecto $proyecto) {
            $informe = $this->de($proyecto);
            $this->reglas->exigir($informe === null ? self::MENSAJE_SIN_INFORME : null);
            assert($informe instanceof InformeCierre);

            $actor = EntregablesDeFase::actor();
            $ahora = CarbonImmutable::now();
            $aprobados = InformeCierre::query()->whereKey($informe->id)->whereNull('aprobado_en')->update([
                'comparacion' => $this->comparacion($proyecto, self::cumplidosDe($informe), self::comentariosDe($informe)),
                'aprobado_en' => new UTCDateTime($ahora),
                'aprobado_por' => $actor,
            ]);
            $this->reglas->exigir($aprobados === 0 ? self::MENSAJE_YA_APROBADO : null);

            $this->auditoria->registrar('cierre.informe.aprobado', 'Aprobación del informe final', self::elemento($proyecto, $informe), [
                new Cambio('aprobado_en', null, $ahora->utc()->toIso8601ZuluString()),
                new Cambio('aprobado_por', null, $actor['nombre']),
            ], [], $proyecto->id);

            $this->entregables->completar($proyecto, CondicionesCierre::INFORME, 'Informe final aprobado.', new ReferenciaEntregable('Informe final', $informe->id, "Aprobado por {$actor['nombre']}."));
        });
    }

    /** Quita la aprobación para corregir el informe y reabre el entregable (FR-008). */
    public function reabrir(Proyecto $proyecto): void
    {
        $this->reglas->cambiar($proyecto->id, function (Proyecto $proyecto) {
            $informe = $this->de($proyecto);
            $this->reglas->exigir($informe?->aprobado_en === null ? self::MENSAJE_NO_APROBADO : null);
            assert($informe instanceof InformeCierre);

            $antes = [$informe->aprobado_en?->utc()->toIso8601ZuluString(), $informe->aprobado_por['nombre'] ?? null];
            $informe->fill(['aprobado_en' => null, 'aprobado_por' => null])->save();

            $this->auditoria->registrar('cierre.informe.reabierto', 'Reapertura del informe final', self::elemento($proyecto, $informe), [
                new Cambio('aprobado_en', $antes[0], null),
                new Cambio('aprobado_por', $antes[1], null),
            ], [], $proyecto->id);

            $this->entregables->reabrir($proyecto, CondicionesCierre::INFORME, self::MOTIVO_REAPERTURA);
        });
    }

    /** @return list<array{descripcion: string, metrica?: string, objetivo: string}> criterios de calidad del plan (spec 006) */
    public static function criteriosDe(Proyecto $proyecto): array
    {
        return PlanProyecto::query()->where('proyecto_id', $proyecto->id)->value('criterios_calidad') ?? [];
    }

    /** @return list<int> índices de los criterios de calidad marcados como cumplidos */
    public static function cumplidosDe(?InformeCierre $informe): array
    {
        $criterios = $informe?->comparacion['calidad']['criterios'] ?? [];

        return array_keys(array_filter(array_values($criterios), fn (array $c) => (bool) ($c['cumplido'] ?? false)));
    }

    /** @return array<string, string|null> */
    public static function comentariosDe(?InformeCierre $informe): array
    {
        $comentarios = [];
        foreach (self::DIMENSIONES as $dimension) {
            $comentarios[$dimension] = $informe?->comparacion[$dimension]['comentario'] ?? null;
        }

        return $comentarios;
    }

    /** @return array<string, string|null> lo que escribe el gerente, para la bitácora */
    private static function resumenAuditable(InformeCierre $informe): array
    {
        $cumplidos = self::cumplidosDe($informe);

        return [
            'resumen' => $informe->resumen,
            'conclusiones' => $informe->conclusiones,
            ...array_combine(
                array_map(fn (string $d) => 'comentario_'.$d, self::DIMENSIONES),
                array_values(self::comentariosDe($informe)),
            ),
            'criterios_cumplidos' => $cumplidos === [] ? null : implode(', ', $cumplidos),
        ];
    }

    private static function texto(?string $texto): ?string
    {
        $texto = trim((string) $texto);

        return $texto === '' ? null : $texto;
    }

    private static function elemento(Proyecto $proyecto, InformeCierre $informe): ElementoAuditado
    {
        return new ElementoAuditado('Informe de cierre', $informe->id, "Informe final · {$proyecto->codigo}");
    }
}
