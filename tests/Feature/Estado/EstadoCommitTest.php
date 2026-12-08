<?php

use App\Services\Estado\Disponibilidad;
use App\Services\Estado\EstadoDependencia;
use App\Services\Estado\VerificadorBaseDatos;

// Spec 011 (research D-22; contracts/metricas-http.md → "Campo commit del estado"; FR-020).

beforeEach(function () {
    app()->instance(VerificadorBaseDatos::class, new class implements VerificadorBaseDatos
    {
        public function verificar(): EstadoDependencia
        {
            return new EstadoDependencia('base_datos', 'Base de datos', Disponibilidad::Operativa, 2);
        }
    });
});

it('incluye el commit de la versión en /estado.json', function () {
    config(['app.commit' => '9f4ef54c0e1d2a3b4c5d6e7f8091a2b3c4d5e6f7']);

    $this->getJson('/estado.json')
        ->assertOk()
        ->assertJsonPath('commit', '9f4ef54c0e1d2a3b4c5d6e7f8091a2b3c4d5e6f7')
        ->assertJsonPath('estado', 'operativo');
});

it('devuelve commit null cuando no se conoce', function () {
    config(['app.commit' => null]);

    $this->getJson('/estado.json')
        ->assertOk()
        ->assertJsonPath('commit', null);
});

it('toma el commit de la variable APP_COMMIT', function () {
    expect(require config_path('app.php'))->toHaveKey('commit');
});

it('muestra el commit abreviado en la página de estado', function () {
    config(['app.commit' => '9f4ef54c0e1d2a3b4c5d6e7f8091a2b3c4d5e6f7']);

    $this->get('/estado')
        ->assertOk()
        ->assertSeeText('Commit')
        ->assertSee('<code>9f4ef54</code>', false)
        ->assertDontSee('9f4ef54c0e1d', false);
});

it('muestra "No disponible" en la página cuando no hay commit', function () {
    config(['app.commit' => null]);

    $this->get('/estado')
        ->assertOk()
        ->assertSeeText('Commit')
        ->assertSeeText('No disponible');
});
