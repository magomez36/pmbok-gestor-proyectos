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
