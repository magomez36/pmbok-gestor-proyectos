<?php

use App\Contracts\Indicadores\ServicioIndicadores;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Planificacion\AprobacionPlanificacion;
use App\Services\Planificacion\EntregablesPlanificacion;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 9 y research D-04, D-21: las líneas base aprobadas son las que leen el historial y el valor ganado de
// la spec 008 (implementación real registrada en AppServiceProvider).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    Auth::login($this->gerente);
    Planificacion::completa($this->proyecto);
    app(EntregablesPlanificacion::class)->sincronizar($this->proyecto);
    app(AprobacionPlanificacion::class)->aprobar($this->proyecto);
});

it('el historial de líneas base de la 008 muestra las tres versiones 1', function () {
    $this->actingAs($this->gerente)->get(route('control.lineas-base.index', $this->proyecto))
        ->assertOk()
        ->assertSeeText('Alcance')
        ->assertSeeText('Cronograma')
        ->assertSeeText('Costo');
});

it('el valor ganado usa el BAC del presupuesto y el valor planificado llega al BAC al terminar el cronograma', function () {
    $indicadores = app(ServicioIndicadores::class);

    $antes = $indicadores->valorGanado($this->proyecto->fresh(), CarbonImmutable::parse('2027-02-01', 'UTC'));
    $despues = $indicadores->valorGanado($this->proyecto->fresh(), CarbonImmutable::parse('2027-05-01', 'UTC'));

    expect($antes->bac)->toBe(3_000_000)
        ->and($antes->pv)->toBe(0)
        ->and($despues->pv)->toBe(3_000_000);
});
