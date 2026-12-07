<?php

use App\Services\Planificacion\ReglasDependencias;

// Spec 006, FR-013; research D-13: dependencias del cronograma sin base de datos.

function act(string $id, string $inicio, string $fin, array $dependencias = [], ?string $nombre = null): array
{
    return ['id' => $id, 'nombre' => $nombre ?? strtoupper($id), 'inicio' => $inicio, 'fin' => $fin, 'dependencias' => $dependencias];
}

function dep(string $id, string $tipo = 'fs', int $desfase = 0): array
{
    return ['actividad_id' => $id, 'tipo' => $tipo, 'desfase_dias' => $desfase];
}

it('acepta las fechas que respetan cada tipo de dependencia', function (string $tipo, int $desfase, string $inicio, string $fin) {
    $todas = [act('a', '2027-03-01', '2027-03-10')];

    expect(ReglasDependencias::error(act('b', $inicio, $fin, [dep('a', $tipo, $desfase)]), $todas))->toBeNull();
})->with([
    'fin a inicio el mismo día' => ['fs', 0, '2027-03-10', '2027-03-20'],
    'fin a inicio con desfase' => ['fs', 2, '2027-03-12', '2027-03-20'],
    'fin a inicio con adelanto' => ['fs', -3, '2027-03-07', '2027-03-20'],
    'inicio a inicio' => ['ss', 0, '2027-03-01', '2027-03-05'],
    'fin a fin' => ['ff', 1, '2027-03-02', '2027-03-11'],
    'inicio a fin' => ['sf', 0, '2027-02-20', '2027-03-01'],
]);

it('rechaza las fechas que no respetan la dependencia y dice desde cuándo se puede', function (string $tipo, int $desfase, string $inicio, string $fin, string $mensaje) {
    $todas = [act('a', '2027-03-01', '2027-03-10', nombre: 'Análisis')];

    expect(ReglasDependencias::error(act('b', $inicio, $fin, [dep('a', $tipo, $desfase)], 'Desarrollo'), $todas))->toBe($mensaje);
})->with([
    'fin a inicio' => ['fs', 0, '2027-03-09', '2027-03-20', '«Desarrollo» depende de «Análisis» (fin a inicio) y no puede empezar antes del 10/03/2027.'],
    'fin a inicio con desfase' => ['fs', 2, '2027-03-11', '2027-03-20', '«Desarrollo» depende de «Análisis» (fin a inicio) y no puede empezar antes del 12/03/2027.'],
    'inicio a inicio' => ['ss', 3, '2027-03-02', '2027-03-20', '«Desarrollo» depende de «Análisis» (inicio a inicio) y no puede empezar antes del 04/03/2027.'],
    'fin a fin' => ['ff', 0, '2027-03-01', '2027-03-09', '«Desarrollo» depende de «Análisis» (fin a fin) y no puede terminar antes del 10/03/2027.'],
    'inicio a fin' => ['sf', 1, '2027-02-01', '2027-03-01', '«Desarrollo» depende de «Análisis» (inicio a fin) y no puede terminar antes del 02/03/2027.'],
]);

it('rechaza depender de sí misma, de una actividad desconocida o dos veces de la misma', function () {
    $todas = [act('a', '2027-03-01', '2027-03-10'), act('b', '2027-03-11', '2027-03-20')];

    expect(ReglasDependencias::error(act('b', '2027-03-11', '2027-03-20', [dep('b')]), $todas))->toBe(ReglasDependencias::MENSAJE_SI_MISMA)
        ->and(ReglasDependencias::error(act('b', '2027-03-11', '2027-03-20', [dep('zz')]), $todas))->toBe(ReglasDependencias::MENSAJE_AJENA)
        ->and(ReglasDependencias::error(act('b', '2027-03-11', '2027-03-20', [dep('a'), dep('a', 'ss')]), $todas))->toBe(ReglasDependencias::MENSAJE_REPETIDA);
});

it('rechaza los ciclos directos e indirectos', function () {
    $todas = [
        act('a', '2027-03-01', '2027-03-10'),
        act('b', '2027-03-11', '2027-03-20', [dep('a')]),
        act('c', '2027-03-21', '2027-03-30', [dep('b')], 'Pruebas'),
    ];

    expect(ReglasDependencias::error(act('a', '2027-03-01', '2027-03-10', [dep('b', 'ss', -30)]), $todas))
        ->toBe('Las dependencias forman un ciclo: «B» ya depende, directa o indirectamente, de esta actividad.')
        ->and(ReglasDependencias::error(act('a', '2027-03-01', '2027-03-10', [dep('c', 'ss', -30)]), $todas))
        ->toBe('Las dependencias forman un ciclo: «Pruebas» ya depende, directa o indirectamente, de esta actividad.');
});

it('una actividad nueva no puede formar ciclos', function () {
    $todas = [act('a', '2027-03-01', '2027-03-10')];

    expect(ReglasDependencias::error(act('', '2027-03-11', '2027-03-12', [dep('a')]), $todas))->toBeNull();
});

it('lista todas las dependencias incumplidas del cronograma', function () {
    // Se movió la predecesora después de guardar la sucesora.
    $todas = [
        act('a', '2027-03-01', '2027-03-15', nombre: 'Análisis'),
        act('b', '2027-03-11', '2027-03-20', [dep('a')], 'Desarrollo'),
        act('c', '2027-03-21', '2027-03-30', [dep('b')]),
    ];

    expect(ReglasDependencias::incumplidas($todas))->toBe(['«Desarrollo» depende de «Análisis» (fin a inicio) y no puede empezar antes del 15/03/2027.']);
});
