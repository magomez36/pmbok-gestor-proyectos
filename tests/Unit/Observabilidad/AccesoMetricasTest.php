<?php

use App\Services\Observabilidad\AccesoMetricas;
use App\Services\Observabilidad\DecisionAcceso;

// Spec 011: tabla "Autorización" de contracts/metricas-http.md (research D-09; FR-004).

it('permite el token correcto cuando hay token configurado', function (string $entorno) {
    config(['observabilidad.metricas.token' => 'secreto-de-prueba']);
    app()->detectEnvironment(fn () => $entorno);

    expect(app(AccesoMetricas::class)->decidir('secreto-de-prueba'))->toBe(DecisionAcceso::Permitido);
})->with(['production', 'local']);

it('rechaza sin datos un token ausente o incorrecto cuando hay token configurado', function (?string $token) {
    config(['observabilidad.metricas.token' => 'secreto-de-prueba']);
    app()->detectEnvironment(fn () => 'production');

    expect(app(AccesoMetricas::class)->decidir($token))->toBe(DecisionAcceso::NoAutorizado);
})->with([
    'sin token' => [null],
    'vacío' => [''],
    'incorrecto' => ['otro-secreto'],
    'prefijo del correcto' => ['secreto-de'],
]);

it('oculta la dirección en producción si no hay token configurado', function (?string $token) {
    config(['observabilidad.metricas.token' => null]);
    app()->detectEnvironment(fn () => 'production');

    expect(app(AccesoMetricas::class)->decidir($token))->toBe(DecisionAcceso::Oculto);
})->with([null, 'cualquiera']);

it('deja abierta la dirección fuera de producción si no hay token configurado', function (string $entorno) {
    config(['observabilidad.metricas.token' => null]);
    app()->detectEnvironment(fn () => $entorno);

    expect(app(AccesoMetricas::class)->decidir(null))->toBe(DecisionAcceso::Permitido);
})->with(['local', 'testing']);
