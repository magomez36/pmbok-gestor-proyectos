<?php

namespace App\Services\Cmi;

use App\Models\Enums\PerspectivaCmi;
use App\Models\IndicadorKpi;
use App\Models\MedicionKpi;
use App\Models\Proyecto;
use App\Services\Control\Indicadores\SemaforoIndicador;
use Illuminate\Support\Collection;

/**
 * Los indicadores activos de un proyecto en las cuatro perspectivas del cuadro de mando integral
 * (spec 010, FR-001 a FR-003; research D-01 a D-03). Los valores son los del servicio de indicadores.
 */
class PerspectivasProyecto
{
    /** Fechas con mediciones que se muestran en cada perspectiva. */
    private const FECHAS = 8;

    /** @return array<string, list<IndicadorEvaluado>> por perspectiva, en el orden de PerspectivaCmi */
    public function de(Proyecto $proyecto, Desempeno $desempeno): array
    {
        $valores = $desempeno->kpis?->valores() ?? [];
        $definiciones = IndicadorKpi::query()->where('activo', true)->orderBy('orden')->get()->toBase();
        $mediciones = MedicionKpi::query()->where('proyecto_id', $proyecto->id)->orderBy('fecha_corte')->get()->toBase();

        $perspectivas = [];
        foreach (PerspectivaCmi::cases() as $perspectiva) {
            $suyas = $definiciones->where('perspectiva', $perspectiva)->values();
            $series = $this->series($mediciones->whereIn('indicador', $suyas->pluck('clave')->all()));

            $perspectivas[$perspectiva->value] = array_values($suyas->map(
                fn (IndicadorKpi $definicion) => $this->evaluar($definicion, $valores[$definicion->clave] ?? null, $series[$definicion->clave] ?? [])
            )->all());
        }

        return $perspectivas;
    }

    /**
     * Fechas con alguna medición entre los indicadores de una perspectiva, de la más antigua a la más reciente.
     *
     * @param  list<IndicadorEvaluado>  $indicadores
     * @return list<string>
     */
    public static function fechas(array $indicadores): array
    {
        $fechas = array_unique(array_merge(...array_map(fn (IndicadorEvaluado $i) => array_keys($i->tendencia->valores), $indicadores)));
        sort($fechas);

        return $fechas;
    }

    /** @param  array<string, float>  $serie */
    private function evaluar(IndicadorKpi $definicion, int|float|null $valor, array $serie): IndicadorEvaluado
    {
        $valor = $valor === null ? null : (float) $valor;
        $color = SemaforoIndicador::color($definicion, $valor);

        return new IndicadorEvaluado($definicion, $valor, $color === null ? null : Semaforo::from($color), new Tendencia($serie, $definicion->sentido));
    }

    /**
     * Valores por indicador y día, solo de las últimas fechas.
     *
     * @param  Collection<int, MedicionKpi>  $mediciones  de la más antigua a la más reciente
     * @return array<string, array<string, float>>
     */
    private function series(Collection $mediciones): array
    {
        $dia = fn (MedicionKpi $medicion) => $medicion->fecha_corte->toDateString();
        $ultimas = $mediciones->map($dia)->unique()->take(-self::FECHAS)->flip();

        $series = [];
        foreach ($mediciones as $medicion) {
            if ($ultimas->has($dia($medicion))) {
                $series[$medicion->indicador][$dia($medicion)] = $medicion->valor;
            }
        }

        return $series;
    }
}
