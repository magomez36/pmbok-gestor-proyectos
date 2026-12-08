<?php

use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\Riesgo;
use App\Models\User;
use App\Services\Planificacion\AprobacionPlanificacion;
use App\Services\Planificacion\EntregablesPlanificacion;
use App\Services\Portafolio\Fases\AprobacionFase;
use App\Services\Portafolio\Fases\MotorFases;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 10 y SC-002: con los nueve entregables completos, el proyecto puede pasar a Ejecución (motor de la 003).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    Auth::login($this->gerente);
    $this->motor = app(MotorFases::class);
});

it('no deja avanzar con entregables pendientes y lo dice en las pantallas', function () {
    expect($this->motor->estado($this->proyecto)->puedeAvanzar)->toBeFalse()
        ->and($this->motor->estado($this->proyecto)->faltantes)->toHaveCount(9);

    $this->actingAs($this->gerente)->get(route('planificacion.equipo.index', $this->proyecto))
        ->assertOk()
        ->assertSeeText('Planificación (fase actual)');
});

it('con la planificación completa y aprobada deja pasar a Ejecución', function () {
    Planificacion::completa($this->proyecto);
    app(EntregablesPlanificacion::class)->sincronizar($this->proyecto);

    expect($this->motor->estado($this->proyecto->fresh())->puedeAvanzar)->toBeFalse();

    app(AprobacionPlanificacion::class)->aprobar($this->proyecto);

    expect($this->motor->estado($this->proyecto->fresh())->puedeAvanzar)->toBeTrue();

    $this->actingAs($this->gerente)->get(route('proyectos.show', $this->proyecto))->assertOk()->assertSeeText('Pasar a Ejecución');

    $avanzado = $this->motor->avanzar($this->proyecto->fresh(), Fase::Planificacion, new AprobacionFase(CarbonImmutable::now(), 'Rosa Vega', 'Sponsor', 'Plan aprobado.'));

    expect($avanzado->fase)->toBe(Fase::Ejecucion);
});

it('si se borra el último riesgo antes de avanzar, vuelve a impedirlo', function () {
    Planificacion::completa($this->proyecto);
    app(EntregablesPlanificacion::class)->sincronizar($this->proyecto);
    app(AprobacionPlanificacion::class)->aprobar($this->proyecto);
    Riesgo::query()->delete();
    app(EntregablesPlanificacion::class)->sincronizar($this->proyecto);

    expect($this->motor->estado($this->proyecto->fresh())->puedeAvanzar)->toBeFalse();
});
