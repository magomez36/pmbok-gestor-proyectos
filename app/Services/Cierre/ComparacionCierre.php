<?php

namespace App\Services\Cierre;

use App\Contracts\Indicadores\ValorGanado;
use App\Services\Planificacion\EntregablesPlanificacion;
use Carbon\CarbonImmutable;

/**
 * Cálculos puros de la comparación del informe final con las líneas base (spec 009, FR-006; data-model.md →
 * InformeCierre.comparacion; research D-03, D-07). Reciben datos ya leídos, para poder probarlos con casos conocidos.
 *
 * Las actividades son listas de `{id, elemento_alcance_id, es_hito, porcentaje_avance, fin_real, hito_cumplido_en}`, con
 * los días como texto AAAA-MM-DD o null.
 */
final class ComparacionCierre
{
    public const SIN_ALCANCE = 'Sin línea base de alcance';

    /**
     * Elementos finales (sin hijos) de la línea base de alcance y cuántos están terminados: con al menos una actividad
     * que no es hito y todas al 100 % (research D-03).
     *
     * @param  list<array{id: string, codigo: string, nombre: string}>|null  $elementos
     * @param  list<string>  $padres  ids de los elementos que tienen hijos
     * @param  list<array<string, mixed>>  $actividades
     * @return array{planificado: string, real: string, elementos_planificados: int, elementos_terminados: int, sin_terminar: list<string>, sin_linea_base: bool}
     */
    public static function alcance(?array $elementos, array $padres, array $actividades): array
    {
        if ($elementos === null) {
            return ['planificado' => self::SIN_ALCANCE, 'real' => self::SIN_ALCANCE, 'elementos_planificados' => 0, 'elementos_terminados' => 0, 'sin_terminar' => [], 'sin_linea_base' => true];
        }

        $finales = array_values(array_filter($elementos, fn (array $e) => ! in_array($e['id'], $padres, true)));
        $sinTerminar = array_values(array_map(
            fn (array $e) => $e['codigo'].' '.$e['nombre'],
            array_filter($finales, fn (array $e) => ! self::terminado($e['id'], $actividades)),
        ));
        $total = count($finales);
        $terminados = $total - count($sinTerminar);

        return [
            'planificado' => EntregablesPlanificacion::plural($total, 'elemento', 'elementos'),
            'real' => "{$terminados} de {$total} elementos terminados",
            'elementos_planificados' => $total,
            'elementos_terminados' => $terminados,
            'sin_terminar' => $sinTerminar,
            'sin_linea_base' => false,
        ];
    }

    /**
     * Fin planificado (último fin de la línea base), fin real (último fin real, si el trabajo entero está terminado),
     * diferencia en días (positiva = retraso) e hitos cumplidos de los planificados.
     *
     * @param  list<array<string, mixed>>|null  $base  actividades de la línea base de cronograma
     * @param  list<array<string, mixed>>  $actividades
     * @return array{fin_planificado: string|null, fin_real: string|null, diferencia_dias: int|null, hitos_planificados: int, hitos_cumplidos: int, sin_linea_base: bool}
     */
    public static function cronograma(?array $base, array $actividades): array
    {
        $finPlanificado = $base === null || $base === [] ? null : max(array_map(fn (array $a) => (string) $a['fin'], $base));
        $finReal = self::finReal($actividades);
        $hitos = array_values(array_map(fn (array $a) => $a['id'], array_filter($base ?? [], fn (array $a) => (bool) $a['es_hito'])));
        $cumplidos = array_filter($actividades, fn (array $a) => in_array($a['id'], $hitos, true) && $a['hito_cumplido_en'] !== null);

        return [
            'fin_planificado' => $finPlanificado,
            'fin_real' => $finReal,
            'diferencia_dias' => self::diferencia($finPlanificado, $finReal),
            'hitos_planificados' => count($hitos),
            'hitos_cumplidos' => count($cumplidos),
            'sin_linea_base' => $base === null,
        ];
    }

    /** @return array{bac_centavos: int, ac_centavos: int, fecha_corte: string, pv_centavos: int, ev_centavos: int, cpi: float|null, spi: float|null, eac_centavos: int|null} */
    public static function costo(ValorGanado $valor): array
    {
        return [
            'bac_centavos' => $valor->bac,
            'ac_centavos' => $valor->ac,
            'fecha_corte' => $valor->fechaCorte->toDateString(),
            'pv_centavos' => $valor->pv,
            'ev_centavos' => $valor->ev,
            'cpi' => $valor->cpi,
            'spi' => $valor->spi,
            'eac_centavos' => $valor->eac,
        ];
    }

    /**
     * @param  list<array{descripcion: string, metrica?: string, objetivo: string}>  $criterios  los del plan del proyecto
     * @param  list<int>  $cumplidos  índices de los criterios que el gerente marca como cumplidos
     * @return array{criterios_cumplidos: int, criterios_totales: int, criterios: list<array{descripcion: string, objetivo: string, cumplido: bool}>}
     */
    public static function calidad(array $criterios, array $cumplidos): array
    {
        $lista = [];
        foreach ($criterios as $indice => $criterio) {
            $lista[] = ['descripcion' => $criterio['descripcion'], 'objetivo' => $criterio['objetivo'], 'cumplido' => in_array($indice, $cumplidos, true)];
        }

        return [
            'criterios_cumplidos' => count(array_filter($lista, fn (array $c) => $c['cumplido'])),
            'criterios_totales' => count($lista),
            'criterios' => $lista,
        ];
    }

    public static function textoDiferencia(?int $dias): string
    {
        return match (true) {
            $dias === null => 'Sin terminar',
            $dias === 0 => 'En la fecha planificada',
            $dias > 0 => EntregablesPlanificacion::plural($dias, 'día', 'días').' de retraso',
            default => EntregablesPlanificacion::plural(-$dias, 'día', 'días').' de adelanto',
        };
    }

    /**
     * Días entre el fin planificado y el real (positivo = retraso), o null si falta alguno.
     * Sirve también para los informes guardados solo con las claves del contrato de la 003 (research D-07).
     */
    public static function diferencia(?string $finPlanificado, ?string $finReal): ?int
    {
        if ($finPlanificado === null || $finReal === null) {
            return null;
        }

        return (int) CarbonImmutable::parse($finPlanificado, 'UTC')->diffInDays(CarbonImmutable::parse($finReal, 'UTC'), false);
    }

    /** @param  list<array<string, mixed>>  $actividades */
    private static function terminado(string $elementoId, array $actividades): bool
    {
        $trabajo = array_filter($actividades, fn (array $a) => $a['elemento_alcance_id'] === $elementoId && ! $a['es_hito']);

        return $trabajo !== [] && array_filter($trabajo, fn (array $a) => (int) $a['porcentaje_avance'] < 100) === [];
    }

    /** @param  list<array<string, mixed>>  $actividades */
    private static function finReal(array $actividades): ?string
    {
        $trabajo = array_filter($actividades, fn (array $a) => ! $a['es_hito']);
        $fines = array_filter(array_map(fn (array $a) => $a['fin_real'], $trabajo));

        return $trabajo === [] || count($fines) < count($trabajo) ? null : max($fines);
    }
}
