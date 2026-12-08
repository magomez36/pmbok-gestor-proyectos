<?php

use App\Services\Observabilidad\LectorMemoria;
use App\Services\Observabilidad\RegistroMetricas;
use Prometheus\Exception\StorageException;
use Prometheus\Storage\InMemory;

// Spec 011: series, etiquetas y buckets de data-model.md §1 (research D-07, D-08, D-11).

function registroEnMemoria(): RegistroMetricas
{
    return new RegistroMetricas(
        new LectorMemoria(base_path('tests/Fixtures/Observabilidad/proc-status.txt')),
        new InMemory,
    );
}

it('declara las cinco series del contrato', function () {
    expect(RegistroMetricas::SERIES)->toBe([
        'pmbok_http_peticiones_total',
        'pmbok_http_duracion_segundos',
        'pmbok_memoria_residente_bytes',
        'pmbok_memoria_limite_bytes',
        'pmbok_info',
    ]);
});

it('cuenta las peticiones por ruta, método y clase de resultado', function () {
    $registro = registroEnMemoria();

    $registro->registrarPeticion('proyectos.index', 'GET', 200, 0.12);
    $registro->registrarPeticion('proyectos.index', 'GET', 204, 0.08);
    $registro->registrarPeticion('login.store', 'POST', 302, 0.4);
    $registro->registrarPeticion('proyectos.show', 'GET', 500, 0.3);

    $texto = $registro->exponer();

    expect($texto)
        ->toContain('# TYPE pmbok_http_peticiones_total counter')
        ->toContain('pmbok_http_peticiones_total{ruta="proyectos.index",metodo="GET",clase="2xx"} 2')
        ->toContain('pmbok_http_peticiones_total{ruta="login.store",metodo="POST",clase="3xx"} 1')
        ->toContain('pmbok_http_peticiones_total{ruta="proyectos.show",metodo="GET",clase="5xx"} 1');
});

it('mide la duración en un histograma por ruta y método con los buckets del contrato', function () {
    $registro = registroEnMemoria();

    $registro->registrarPeticion('proyectos.index', 'GET', 200, 0.12);
    $registro->registrarPeticion('proyectos.index', 'GET', 500, 3.0);

    $texto = $registro->exponer();

    expect($texto)->toContain('# TYPE pmbok_http_duracion_segundos histogram');

    foreach (['0.025', '0.05', '0.1', '0.25', '0.5', '1', '2.5', '5', '10', '+Inf'] as $limite) {
        expect($texto)->toContain('pmbok_http_duracion_segundos_bucket{ruta="proyectos.index",metodo="GET",le="'.$limite.'"}');
    }

    expect($texto)
        ->toContain('pmbok_http_duracion_segundos_bucket{ruta="proyectos.index",metodo="GET",le="0.1"} 0')
        ->toContain('pmbok_http_duracion_segundos_bucket{ruta="proyectos.index",metodo="GET",le="0.25"} 1')
        ->toContain('pmbok_http_duracion_segundos_bucket{ruta="proyectos.index",metodo="GET",le="5"} 2')
        ->toContain('pmbok_http_duracion_segundos_count{ruta="proyectos.index",metodo="GET"} 2')
        ->not->toContain('pmbok_http_duracion_segundos_bucket{ruta="proyectos.index",metodo="GET",clase=');
});

it('normaliza los métodos desconocidos a OTROS', function () {
    $registro = registroEnMemoria();

    $registro->registrarPeticion('sin_ruta', 'PROPFIND', 404, 0.01);
    $registro->registrarPeticion('sin_ruta', 'get', 404, 0.01);

    expect($registro->exponer())
        ->toContain('pmbok_http_peticiones_total{ruta="sin_ruta",metodo="OTROS",clase="4xx"} 1')
        ->toContain('pmbok_http_peticiones_total{ruta="sin_ruta",metodo="GET",clase="4xx"} 1');
});

it('clasifica cualquier código fuera de 2xx-5xx como su centena', function () {
    expect(RegistroMetricas::clase(101))->toBe('1xx')
        ->and(RegistroMetricas::clase(200))->toBe('2xx')
        ->and(RegistroMetricas::clase(404))->toBe('4xx')
        ->and(RegistroMetricas::clase(503))->toBe('5xx');
});

it('publica la memoria residente, el límite y la información de la versión', function () {
    config([
        'observabilidad.memoria_limite_mb' => 512,
        'app.version' => '0.3.0',
        'app.commit' => 'abc1234def',
    ]);

    $texto = registroEnMemoria()->exponer();

    expect($texto)
        ->toContain('# TYPE pmbok_memoria_residente_bytes gauge')
        ->toContain('pmbok_memoria_residente_bytes 150994944')
        ->toContain('pmbok_memoria_limite_bytes 536870912')
        ->toContain('pmbok_info{version="0.3.0",commit="abc1234def",entorno="testing"} 1')
        ->not->toContain('php_info');
});

it('no publica el límite de memoria si es 0 y marca el commit desconocido', function () {
    config(['observabilidad.memoria_limite_mb' => 0, 'app.commit' => null]);

    $texto = registroEnMemoria()->exponer();

    expect($texto)
        ->not->toContain('pmbok_memoria_limite_bytes')
        ->toContain('commit="desconocido"');
});

it('usa el almacén en memoria en la consola cuando está en automático', function () {
    config(['observabilidad.metricas.almacen' => 'auto']);

    expect(RegistroMetricas::crearAlmacen())->toBeInstanceOf(InMemory::class);
});

it('usa el almacén en memoria cuando se pide expresamente', function () {
    config(['observabilidad.metricas.almacen' => 'memoria']);

    expect(RegistroMetricas::crearAlmacen())->toBeInstanceOf(InMemory::class);
});

it('falla de forma explícita si se pide APCu y no está activo en la consola', function () {
    config(['observabilidad.metricas.almacen' => 'apcu']);

    RegistroMetricas::crearAlmacen();
})->throws(StorageException::class);

it('el contenedor devuelve siempre el mismo registro en una petición', function () {
    expect(app(RegistroMetricas::class))->toBe(app(RegistroMetricas::class));
});
