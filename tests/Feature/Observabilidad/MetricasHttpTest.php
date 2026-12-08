<?php

use App\Services\Estado\Disponibilidad;
use App\Services\Estado\EstadoDependencia;
use App\Services\Estado\VerificadorBaseDatos;
use App\Services\Observabilidad\LectorMemoria;
use App\Services\Observabilidad\RegistroMetricas;
use Illuminate\Support\Facades\Log;
use Prometheus\Storage\InMemory;

// Spec 011: GET /metrics (contracts/metricas-http.md; FR-002, FR-003, FR-004; research D-09).

beforeEach(function () {
    app()->instance(VerificadorBaseDatos::class, new class implements VerificadorBaseDatos
    {
        public function verificar(): EstadoDependencia
        {
            return new EstadoDependencia('base_datos', 'Base de datos', Disponibilidad::Operativa, 1);
        }
    });
});

it('publica las métricas en formato Prometheus sin token fuera de producción', function () {
    $this->getJson('/estado.json')->assertOk();
    $this->getJson('/estado.json')->assertOk();

    $respuesta = $this->get('/metrics')->assertOk();

    expect($respuesta->headers->get('Content-Type'))->toStartWith('text/plain; version=0.0.4')
        ->and($respuesta->headers->get('Cache-Control'))->toContain('no-store')
        ->and($respuesta->getContent())
        ->toContain('pmbok_http_peticiones_total{ruta="estado.json",metodo="GET",clase="2xx"} 2')
        ->toContain('pmbok_memoria_residente_bytes')
        ->toContain('pmbok_info{');
});

it('no abre sesión ni devuelve cookies', function () {
    $respuesta = $this->get('/metrics')->assertOk();

    expect($respuesta->headers->getCookies())->toBe([]);
});

it('exige el bearer token cuando está configurado', function () {
    config(['observabilidad.metricas.token' => 'secreto-de-prueba']);

    $sinToken = $this->get('/metrics')->assertUnauthorized();
    expect($sinToken->getContent())->toBe('')
        ->and($sinToken->headers->get('WWW-Authenticate'))->toBe('Bearer realm="metricas"');

    $this->withHeader('Authorization', 'Bearer otro')->get('/metrics')->assertUnauthorized();
    $this->withHeader('Authorization', 'Basic '.base64_encode('a:secreto-de-prueba'))->get('/metrics')->assertUnauthorized();

    $this->withHeader('Authorization', 'Bearer secreto-de-prueba')
        ->get('/metrics')
        ->assertOk()
        ->assertSee('pmbok_info', false);
});

it('responde 404 en producción si no hay token configurado', function () {
    config(['observabilidad.metricas.token' => null]);
    app()->detectEnvironment(fn () => 'production');

    $this->get('/metrics')->assertNotFound();
});

it('responde 503 sin datos y deja un aviso si el almacén falla al leer', function () {
    $almacen = Mockery::mock(InMemory::class)->makePartial();
    $almacen->shouldReceive('collect')->andThrow(new RuntimeException('Almacén caído'));
    app()->instance(RegistroMetricas::class, new RegistroMetricas(new LectorMemoria, $almacen));
    Log::spy();

    $respuesta = $this->get('/metrics')->assertStatus(503);

    expect($respuesta->getContent())->toBe('');
    Log::shouldHaveReceived('warning')->once();
});

it('solo admite GET', function () {
    $this->post('/metrics')->assertStatus(405);
});
