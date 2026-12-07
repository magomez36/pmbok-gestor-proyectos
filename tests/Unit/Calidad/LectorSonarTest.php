<?php

use App\Services\Calidad\LectorSonar;

$fixtures = dirname(__DIR__, 2).'/Fixtures/Calidad';

it('lee un Quality Gate aprobado y la cobertura del código nuevo del periodo', function () use ($fixtures) {
    expect((new LectorSonar)->leer($fixtures.'/sonar-ok.json'))
        ->toBe(['qualityGate' => 'OK', 'coberturaCodigoNuevo' => 91.3]);
});

it('lee un Quality Gate fallido con la cobertura en value', function () use ($fixtures) {
    expect((new LectorSonar)->leer($fixtures.'/sonar-error.json'))
        ->toBe(['qualityGate' => 'ERROR', 'coberturaCodigoNuevo' => 62.0]);
});

it('devuelve NONE y null si no hay datos', function () use ($fixtures) {
    $sinDatos = ['qualityGate' => 'NONE', 'coberturaCodigoNuevo' => null];

    expect((new LectorSonar)->leer($fixtures.'/sonar-sin-datos.json'))->toBe($sinDatos)
        ->and((new LectorSonar)->leer($fixtures.'/no-existe.json'))->toBe($sinDatos)
        ->and((new LectorSonar)->leer(null))->toBe($sinDatos);
});

it('trata un estado desconocido como NONE', function () {
    $archivo = tempnam(sys_get_temp_dir(), 'sonar');
    file_put_contents($archivo, json_encode(['project_status' => ['projectStatus' => ['status' => 'WARN']]]));

    expect((new LectorSonar)->leer($archivo)['qualityGate'])->toBe('NONE');
});

// Spec 003 (research D-24): issues nuevos del PR, de api/issues/search.

it('lee 0 issues nuevos', function () use ($fixtures) {
    $issues = (new LectorSonar)->issues($fixtures.'/sonar-issues-ninguno.json');

    expect($issues?->total)->toBe(0)
        ->and($issues?->lista)->toBe([]);
});

it('lee el total y la lista de issues nuevos con su severidad, mensaje, archivo y línea', function () use ($fixtures) {
    $issues = (new LectorSonar)->issues($fixtures.'/sonar-issues-varios.json');

    expect($issues?->total)->toBe(3)
        ->and(array_map(fn ($i) => [$i->severidad, $i->mensaje, $i->archivo, $i->linea], $issues->lista))->toBe([
            ['CRITICAL', 'Define a constant instead of duplicating this literal "fase" 4 times.', 'app/Services/Portafolio/MotorFases.php', 42],
            ['MEDIUM', 'Remove the unused function parameter "$request".', 'app/Http/Controllers/Portafolio/FaseController.php', 7],
            ['MINOR', 'Anchors must have content.', 'resources/views/portafolio/index.blade.php', null],
        ]);
});

it('devuelve null si no hay datos de issues', function () use ($fixtures) {
    $lector = new LectorSonar;

    expect($lector->issues($fixtures.'/sonar-sin-issues-disponibles.json'))->toBeNull()
        ->and($lector->issues($fixtures.'/sonar-ok.json'))->toBeNull()
        ->and($lector->issues($fixtures.'/no-existe.json'))->toBeNull()
        ->and($lector->issues(null))->toBeNull();
});
