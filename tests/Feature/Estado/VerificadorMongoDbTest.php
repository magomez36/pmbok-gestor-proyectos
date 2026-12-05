<?php

use App\Services\Estado\Disponibilidad;
use App\Services\Estado\VerificadorBaseDatos;
use App\Services\Estado\VerificadorMongoDb;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

afterEach(fn () => DB::purge('mongodb'));

it('es la implementación registrada en el contenedor', function () {
    expect(app(VerificadorBaseDatos::class))->toBeInstanceOf(VerificadorMongoDb::class);
});

it('detecta MongoDB operativo y mide la latencia', function () {
    $dependencia = app(VerificadorMongoDb::class)->verificar();

    expect($dependencia->nombre)->toBe('base_datos')
        ->and($dependencia->etiqueta)->toBe('Base de datos')
        ->and($dependencia->estado)->toBe(Disponibilidad::Operativa)
        ->and($dependencia->latenciaMs)->toBeGreaterThanOrEqual(0);
});

it('informa no disponible sin lanzar excepciones si MongoDB no responde, en menos de 3 s', function () {
    Log::spy();
    config([
        'database.connections.mongodb.host' => '127.0.0.1',
        'database.connections.mongodb.port' => 1,
        'database.connections.mongodb.options.serverSelectionTimeoutMS' => 500,
    ]);
    DB::purge('mongodb');

    $inicio = microtime(true);
    $dependencia = app(VerificadorMongoDb::class)->verificar();
    $duracion = microtime(true) - $inicio;

    expect($dependencia->estado)->toBe(Disponibilidad::NoDisponible)
        ->and($dependencia->latenciaMs)->toBeNull()
        ->and($duracion)->toBeLessThan(3.0);

    Log::shouldHaveReceived('warning')->once();
});
