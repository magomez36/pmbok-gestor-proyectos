<?php

use App\Services\Calidad\LectorClover;

$fixtures = dirname(__DIR__, 2).'/Fixtures/Calidad';

it('calcula el porcentaje de sentencias cubiertas del proyecto con un decimal', function () use ($fixtures) {
    // 432 / 500 = 86,4 %
    expect((new LectorClover)->leer($fixtures.'/clover.xml'))->toBe(86.4);
});

it('devuelve 0 si no hay sentencias', function () {
    $archivo = tempnam(sys_get_temp_dir(), 'clover');
    file_put_contents($archivo, '<coverage><project><metrics statements="0" coveredstatements="0"/></project></coverage>');

    expect((new LectorClover)->leer($archivo))->toBe(0.0);
});

it('devuelve null si el archivo no existe o no tiene métricas del proyecto', function () use ($fixtures) {
    $sinMetricas = tempnam(sys_get_temp_dir(), 'clover');
    file_put_contents($sinMetricas, '<coverage><project/></coverage>');

    expect((new LectorClover)->leer($fixtures.'/no-existe.xml'))->toBeNull()
        ->and((new LectorClover)->leer($sinMetricas))->toBeNull()
        ->and((new LectorClover)->leer(null))->toBeNull();
});
