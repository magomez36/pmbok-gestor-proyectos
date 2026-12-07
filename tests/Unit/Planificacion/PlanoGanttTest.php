<?php

use App\Services\Planificacion\PlanoGantt;
use Carbon\CarbonImmutable;

// Spec 006, FR-014; research D-14: escala de tiempo y posición de las barras del Gantt.

function tramo(string $id, string $inicio, string $fin): array
{
    return ['id' => $id, 'inicio' => CarbonImmutable::parse($inicio, 'UTC'), 'fin' => CarbonImmutable::parse($fin, 'UTC')];
}

it('va de la primera fecha de inicio a la última de fin', function () {
    $plano = PlanoGantt::para([tramo('b', '2027-03-11', '2027-04-09'), tramo('a', '2027-03-01', '2027-03-10')]);

    expect($plano['desde']->toDateString())->toBe('2027-03-01')
        ->and($plano['hasta']->toDateString())->toBe('2027-04-09')
        ->and($plano['dias'])->toBe(40);
});

it('sitúa cada barra con su margen y su ancho en porcentaje', function () {
    $plano = PlanoGantt::para([tramo('a', '2027-03-01', '2027-03-10'), tramo('b', '2027-03-11', '2027-04-09'), tramo('h', '2027-04-09', '2027-04-09')]);

    expect($plano['barras']['a'])->toBe(['margen' => 0.0, 'ancho' => 25.0])
        ->and($plano['barras']['b'])->toBe(['margen' => 25.0, 'ancho' => 75.0])
        ->and($plano['barras']['h'])->toBe(['margen' => 97.5, 'ancho' => 2.5]);
});

it('marca el comienzo de cada mes dentro del rango', function () {
    $plano = PlanoGantt::para([tramo('a', '2027-03-01', '2027-04-09')]);

    expect($plano['meses'])->toBe([
        ['etiqueta' => 'mar 2027', 'posicion' => 0.0],
        ['etiqueta' => 'abr 2027', 'posicion' => 77.5],
    ]);
});

it('marca solo los meses que empiezan dentro del rango si no empieza el día 1', function () {
    $plano = PlanoGantt::para([tramo('a', '2027-12-20', '2028-01-08')]);

    expect(array_column($plano['meses'], 'etiqueta'))->toBe(['dic 2027', 'ene 2028'])
        ->and($plano['meses'][0]['posicion'])->toBe(0.0)
        ->and($plano['meses'][1]['posicion'])->toBe(60.0);
});

it('no falla con un cronograma vacío', function () {
    expect(PlanoGantt::para([]))->toBe(['desde' => null, 'hasta' => null, 'dias' => 0, 'barras' => [], 'meses' => []]);
});
