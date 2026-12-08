<?php

use App\Services\Control\Indicadores\CalculoValorGanado;
use Carbon\CarbonImmutable;

// Spec 008, historia 1: valor ganado con casos calculados a mano (FR-001, SC-001; research D-05, D-06). Importes en centavos.

/** @return array{inicio: string, fin: string, valor: int, avance: int, inicio_real: string|null} */
function actividadPlanificada(string $inicio, string $fin, int $valor, int $avance, ?string $inicioReal = null): array
{
    return ['inicio' => $inicio, 'fin' => $fin, 'valor' => $valor, 'avance' => $avance, 'inicio_real' => $inicioReal];
}

beforeEach(function () {
    $this->corte = CarbonImmutable::parse('2026-06-30', 'UTC');
});

it('calcula todas las medidas de casos conocidos', function (int $avance, int $ac, array $esperado) {
    // BAC 100 000,00: 50 000,00 ya debían estar hechos y 50 000,00 son del futuro.
    $vg = CalculoValorGanado::calcular($this->corte, 10_000_000, [
        actividadPlanificada('2026-01-01', '2026-06-30', 5_000_000, $avance),
        actividadPlanificada('2026-07-01', '2026-12-31', 5_000_000, 0),
    ], $ac);

    expect([$vg->bac, $vg->pv, $vg->ev, $vg->ac, $vg->cv, $vg->sv])->toBe([10_000_000, 5_000_000, ...$esperado['importes']])
        ->and(round($vg->cpi, 4))->toBe($esperado['cpi'])
        ->and(round($vg->spi, 4))->toBe($esperado['spi'])
        ->and([$vg->eac, $vg->etc, $vg->vac])->toBe($esperado['estimaciones']);
})->with([
    'en plan' => [100, 4_800_000, ['importes' => [5_000_000, 4_800_000, 200_000, 0], 'cpi' => 1.0417, 'spi' => 1.0, 'estimaciones' => [9_600_000, 4_800_000, 400_000]]],
    'sobrecosto' => [90, 5_625_000, ['importes' => [4_500_000, 5_625_000, -1_125_000, -500_000], 'cpi' => 0.8, 'spi' => 0.9, 'estimaciones' => [12_500_000, 6_875_000, -2_500_000]]],
    'retrasado' => [90, 4_500_000, ['importes' => [4_500_000, 4_500_000, 0, -500_000], 'cpi' => 1.0, 'spi' => 0.9, 'estimaciones' => [10_000_000, 5_500_000, 0]]],
]);

it('reparte el valor planificado por días, contando el de inicio y el de corte', function (string $corte, int $pv) {
    $vg = CalculoValorGanado::calcular(CarbonImmutable::parse($corte, 'UTC'), 1_000_000, [actividadPlanificada('2026-06-01', '2026-06-10', 1_000_000, 0)], 0);

    expect($vg->pv)->toBe($pv);
})->with([
    'el día anterior' => ['2026-05-31', 0],
    'el primer día' => ['2026-06-01', 100_000],
    'a la mitad' => ['2026-06-05', 500_000],
    'el último día' => ['2026-06-10', 1_000_000],
    'después' => ['2026-08-01', 1_000_000],
]);

it('no cuenta el avance de una actividad que empezó después del corte', function () {
    $vg = CalculoValorGanado::calcular($this->corte, 2_000_000, [
        actividadPlanificada('2026-06-01', '2026-06-30', 1_000_000, 50, '2026-06-30'),
        actividadPlanificada('2026-06-01', '2026-06-30', 1_000_000, 50, '2026-07-01'),
    ], 0);

    expect($vg->ev)->toBe(500_000);
});

it('deja sin valor lo que no se puede calcular', function () {
    $sinNada = CalculoValorGanado::calcular($this->corte, 0, [], 0);
    $sinAvance = CalculoValorGanado::calcular($this->corte, 1_000_000, [actividadPlanificada('2026-06-01', '2026-06-30', 1_000_000, 0)], 200_000);

    expect([$sinNada->cpi, $sinNada->spi, $sinNada->eac, $sinNada->etc, $sinNada->vac])->toBe([null, null, null, null, null])
        // Con gasto y sin avance el CPI es 0, y BAC / 0 no tiene resultado.
        ->and([$sinAvance->cpi, $sinAvance->spi, $sinAvance->eac, $sinAvance->etc, $sinAvance->vac])->toBe([0.0, 0.0, null, null, null]);
});

it('sin línea base de costo, el presupuesto y lo planificado son cero', function () {
    $vg = CalculoValorGanado::calcular($this->corte, null, [actividadPlanificada('2026-06-01', '2026-06-30', 1_000_000, 50)], 300_000);

    expect([$vg->bac, $vg->pv, $vg->ev, $vg->ac, $vg->cpi, $vg->spi])->toBe([0, 0, 0, 300_000, null, null]);
});
