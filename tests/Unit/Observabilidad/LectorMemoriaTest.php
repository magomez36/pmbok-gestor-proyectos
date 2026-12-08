<?php

use App\Services\Observabilidad\LectorMemoria;

// Spec 011: memoria residente del proceso (research D-11).

it('lee VmRSS de /proc/self/status y lo convierte a bytes', function () {
    $lector = new LectorMemoria(base_path('tests/Fixtures/Observabilidad/proc-status.txt'));

    expect($lector->residenteBytes())->toBe(147456 * 1024);
});

it('usa la memoria de PHP si el archivo no tiene VmRSS', function () {
    $lector = new LectorMemoria(base_path('tests/Fixtures/Observabilidad/proc-status-sin-rss.txt'));

    expect($lector->residenteBytes())->toBeGreaterThan(0)
        ->and($lector->residenteBytes() % 1024)->toBe(0);
});

it('usa la memoria de PHP si el archivo no existe', function () {
    $lector = new LectorMemoria('/no/existe/status');

    expect($lector->residenteBytes())->toBeGreaterThan(0);
});

it('por defecto lee el proceso actual', function () {
    expect((new LectorMemoria)->residenteBytes())->toBeGreaterThan(1024 * 1024);
});
