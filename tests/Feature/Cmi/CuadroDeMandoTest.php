<?php

use App\Contracts\Indicadores\ServicioIndicadores;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Services\Cmi\CuadroDeMando;
use App\Services\Cmi\Semaforo;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Dobles\Indicadores\CasosConocidos;
use Tests\Dobles\Indicadores\ServicioIndicadoresDePrueba;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 005, historia 1: ficha de un proyecto (FR-001, FR-005, FR-006, FR-008; research D-04).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->doble = new ServicioIndicadoresDePrueba;
});

it('reúne los días en la fase, el desempeño y la salud', function () {
    $proyecto = Proyecto::factory()->enFase(Fase::Ejecucion)->create(['fase_iniciada_en' => now()->subDays(12)]);
    $this->app->instance(ServicioIndicadores::class, $this->doble);

    $ficha = app(CuadroDeMando::class)->deProyecto($proyecto);

    expect($ficha->dias)->toBe(12)
        ->and($ficha->desempeno->cpi)->toBe(1.04)
        ->and($ficha->salud->semaforo)->toBe(Semaforo::Verde)
        ->and($ficha->alertas)->toBe([]);
});

it('avisa de la salud roja y de la amarilla con su causa', function (string $caso, array $alertas) {
    $proyecto = Proyecto::factory()->enFase(Fase::Ejecucion)->create();
    $this->app->instance(ServicioIndicadores::class, $this->doble->fijar($proyecto, CasosConocidos::{$caso}($proyecto->id)));

    expect(app(CuadroDeMando::class)->deProyecto($proyecto)->alertas)->toBe($alertas);
})->with([
    'sobrecosto' => ['sobrecosto', ['Costo fuera del plan']],
    'retrasado' => ['retrasado', ['Cronograma en riesgo']],
]);

it('avisa de la falta de mediciones solo desde Ejecución', function (Fase $fase, array $alertas) {
    $proyecto = Proyecto::factory()->enFase($fase)->create();
    $ficha = app(CuadroDeMando::class)->deProyecto($proyecto);

    expect($ficha->salud->semaforo)->toBe(Semaforo::Verde)->and($ficha->alertas)->toBe($alertas);
})->with([
    [Fase::Inicio, []],
    [Fase::Planificacion, []],
    [Fase::Ejecucion, [CuadroDeMando::ALERTA_SIN_MEDICIONES]],
    [Fase::SeguimientoControl, [CuadroDeMando::ALERTA_SIN_MEDICIONES]],
    [Fase::Cierre, [CuadroDeMando::ALERTA_SIN_MEDICIONES]],
]);

it('avisa del proyecto en pausa además de su salud', function () {
    $proyecto = Proyecto::factory()->enFase(Fase::Ejecucion)->enPausa()->create();
    $this->app->instance(ServicioIndicadores::class, $this->doble->fijar($proyecto, CasosConocidos::retrasado($proyecto->id)));

    expect(app(CuadroDeMando::class)->deProyecto($proyecto)->alertas)->toBe(['Cronograma en riesgo', CuadroDeMando::ALERTA_EN_PAUSA]);
});

it('no da días ni alertas de un proyecto cerrado, aunque terminara mal', function () {
    $proyecto = Proyecto::factory()->cerrado()->create();
    $this->app->instance(ServicioIndicadores::class, $this->doble->fijar($proyecto, CasosConocidos::sobrecosto($proyecto->id)));

    $ficha = app(CuadroDeMando::class)->deProyecto($proyecto);

    expect($ficha->dias)->toBeNull()->and($ficha->alertas)->toBe([])->and($ficha->salud->semaforo)->toBe(Semaforo::Rojo);
});
