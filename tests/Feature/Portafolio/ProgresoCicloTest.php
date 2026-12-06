<?php

use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Portafolio\Fases\MotorFases;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Portafolio\Soporte\Fases;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 4: indicador del ciclo de vida con las cinco fases y qué falta para avanzar
// (FR-023; research D-20; contracts/motor-fases.md → "Indicador de progreso").

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->motor = app(MotorFases::class);
    $this->gerente = User::factory()->gerente()->create();
});

it('marca las fases anteriores como completadas, la actual con lo que falta y las siguientes pendientes', function (Fase $fase, array $estados) {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase($fase)->create();

    $pasos = $this->motor->pasosDelIndicador($proyecto);

    expect(array_column($pasos, 'etiqueta'))->toBe(['Inicio', 'Planificación', 'Ejecución', 'Seguimiento y control', 'Cierre'])
        ->and(array_column($pasos, 'estado'))->toBe($estados)
        ->and(array_column($pasos, 'url'))->each->toBe(route('proyectos.show', $proyecto));

    $actual = $pasos[$fase->numero() - 1];
    expect($actual['detalle'])->toStartWith('Falta')
        ->and(collect($pasos)->filter(fn ($p) => isset($p['detalle']))->count())->toBe(1);
})->with([
    'Inicio' => [Fase::Inicio, ['actual', 'pendiente', 'pendiente', 'pendiente', 'pendiente']],
    'Planificación' => [Fase::Planificacion, ['completado', 'actual', 'pendiente', 'pendiente', 'pendiente']],
    'Ejecución' => [Fase::Ejecucion, ['completado', 'completado', 'actual', 'pendiente', 'pendiente']],
    'Seguimiento y control' => [Fase::SeguimientoControl, ['completado', 'completado', 'completado', 'actual', 'pendiente']],
    'Cierre' => [Fase::Cierre, ['completado', 'completado', 'completado', 'completado', 'actual']],
]);

it('dice que está lista para pasar cuando no falta nada', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
    Fases::completarObligatorios($proyecto);

    expect($this->motor->pasosDelIndicador($proyecto)[0]['detalle'])->toBe('Lista para pasar a Planificación');
});

it('con el proyecto cerrado marca las cinco fases como completadas', function () {
    $pasos = $this->motor->pasosDelIndicador(Proyecto::factory()->paraGerente($this->gerente)->cerrado()->create());

    expect(array_column($pasos, 'estado'))->toBe(array_fill(0, 5, 'completado'))
        ->and($pasos[4]['detalle'])->toBe('Proyecto cerrado');
});

it('pinta el indicador en las pantallas del proyecto', function (string $ruta, string $quien) {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create(['codigo' => 'PRY-100']);
    Fases::completarObligatorios($proyecto);
    $usuario = $quien === 'superadmin' ? User::factory()->superadmin()->create() : $this->gerente;

    $html = $this->actingAs($usuario)->get(route($ruta, $proyecto))->assertOk()->getContent();

    expect($html)->toContain('aria-label="Ciclo de vida de PRY-100')
        ->and(substr_count($html, 'aria-current="step"'))->toBe(1)
        ->and($html)->toContain('Lista para pasar a Ejecución')
        ->and($html)->toContain('(completada)')
        ->and($html)->toContain('(fase actual)')
        ->and($html)->toContain('(pendiente)');
})->with([
    'detalle' => ['proyectos.show', 'gerente'],
    'edición' => ['proyectos.edit', 'superadmin'],
    'paso de fase' => ['proyectos.fase.avanzar.formulario', 'gerente'],
    'retroceso' => ['proyectos.fase.retroceder.confirmar', 'gerente'],
]);
