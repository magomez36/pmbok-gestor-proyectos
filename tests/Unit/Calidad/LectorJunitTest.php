<?php

use App\Services\Calidad\LectorJunit;

$fixtures = dirname(__DIR__, 2).'/Fixtures/Calidad';

it('lee los totales de un informe sin fallos', function () use ($fixtures) {
    expect((new LectorJunit)->leer($fixtures.'/junit-ok.xml'))
        ->toBe(['total' => 10, 'superados' => 10, 'fallidos' => 0, 'omitidos' => 0]);
});

it('cuenta errores como fallidos y descuenta los omitidos', function () use ($fixtures) {
    expect((new LectorJunit)->leer($fixtures.'/junit-fallos.xml'))
        ->toBe(['total' => 42, 'superados' => 36, 'fallidos' => 3, 'omitidos' => 3]);
});

it('devuelve null si el archivo no existe, está vacío o no es XML válido', function () use ($fixtures) {
    $vacio = tempnam(sys_get_temp_dir(), 'junit');
    $roto = tempnam(sys_get_temp_dir(), 'junit');
    file_put_contents($roto, '<testsuites><testsuite');

    expect((new LectorJunit)->leer($fixtures.'/no-existe.xml'))->toBeNull()
        ->and((new LectorJunit)->leer($vacio))->toBeNull()
        ->and((new LectorJunit)->leer($roto))->toBeNull()
        ->and((new LectorJunit)->leer(null))->toBeNull();
});
