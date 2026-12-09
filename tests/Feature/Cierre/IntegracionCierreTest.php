<?php

use App\Models\DefinicionEntregable;
use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\InformeCierre;
use App\Models\User;
use App\Services\Portafolio\Fases\AprobacionFase;
use App\Services\Portafolio\Fases\MotorFases;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Cierre\Soporte\Cierre;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 009, SC-001 a SC-003 y plan.md §4 (criterio de la 009): el gerente cierra un proyecto de punta a punta por las
// pantallas; el proyecto queda en solo lectura y sus lecciones pasan a la biblioteca del portafolio.

beforeEach(function () {
    Ejecucion::fijarHora();
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    ['proyecto' => $this->proyecto, 'partes' => $partes] = Cierre::proyecto($this->gerente, Fase::SeguimientoControl);
    Cierre::terminarTrabajo($partes);
    Cierre::entregableAceptado($this->proyecto);
    Cierre::leccion($this->proyecto, ['titulo' => 'Revisar el alcance cada sprint']);
});

it('pasa de Seguimiento y control a Cierre, cierra el proyecto por las pantallas y comparte sus lecciones', function () {
    $this->actingAs($this->gerente);

    // Desde Seguimiento y control, con sus obligatorios completos, el gerente pasa a Cierre con el motor de la 003.
    $this->get(route('cierre.aceptacion.show', $this->proyecto))->assertOk()->assertSee('El proyecto está en la fase de Seguimiento y control');
    DefinicionEntregable::query()->where('fase', Fase::SeguimientoControl->value)->where('obligatorio', true)
        ->pluck('clave')->each(fn (string $clave) => Cierre::marcarCompleto($this->proyecto, $clave));
    app(MotorFases::class)->avanzar($this->proyecto->refresh(), Fase::SeguimientoControl,
        new AprobacionFase(CarbonImmutable::parse('2027-03-14', 'America/Guayaquil'), 'Rosa Vega', 'Sponsor', 'Pasa a Cierre.'));
    expect($this->proyecto->refresh()->fase)->toBe(Fase::Cierre);

    $this->post(route('cierre.aceptacion.store', $this->proyecto), Cierre::aceptacion())->assertSessionHasNoErrors();
    $this->put(route('cierre.informe.update', $this->proyecto), Cierre::informe())->assertSessionHasNoErrors();
    $this->post(route('cierre.informe.aprobar', $this->proyecto))->assertSessionHasNoErrors();
    $this->post(route('cierre.lecciones.consolidar', $this->proyecto))->assertSessionHasNoErrors();

    $this->get(route('cierre.resumen', $this->proyecto))->assertSeeText('3 de 3 entregables del Cierre completos.');

    $this->post(route('cierre.aprobacion.store', $this->proyecto), Cierre::aprobacion())
        ->assertRedirect(route('cierre.resumen', $this->proyecto))->assertSessionHas('status', 'Proyecto cerrado.');

    $proyecto = $this->proyecto->refresh();
    $informe = InformeCierre::query()->where('proyecto_id', $proyecto->id)->sole();
    expect($proyecto->estado)->toBe(EstadoProyecto::Cerrado)
        ->and($informe->aprobado_en)->not->toBeNull()
        ->and($informe->comparacion['costo']['bac_centavos'])->toBe(3_000_000)
        ->and(Ejecucion::cuenta('cierre.aceptacion.registrada'))->toBe(1)
        ->and(Ejecucion::cuenta('cierre.informe.aprobado'))->toBe(1)
        ->and(Ejecucion::cuenta('cierre.lecciones.consolidadas'))->toBe(1)
        ->and(Ejecucion::cuenta('portafolio.proyecto.cerrado'))->toBe(1);

    // Solo lectura: el informe ya no se puede reabrir y nada se puede añadir.
    $this->delete(route('cierre.informe.reabrir', $this->proyecto))->assertSessionHasErrors('cierre');
    expect($informe->refresh()->aprobado_en)->not->toBeNull();

    // La lección llega a la biblioteca: el gerente ve su proyecto; otro gerente, la lección sin el proyecto.
    $this->get(route('cierre.biblioteca'))->assertOk()->assertSee('Revisar el alcance cada sprint')->assertSee('PRY-900');
    $this->actingAs(User::factory()->gerente()->create())->get(route('cierre.biblioteca'))
        ->assertOk()->assertSee('Revisar el alcance cada sprint')->assertSee('Otro proyecto del portafolio')->assertDontSee('PRY-900');
});
