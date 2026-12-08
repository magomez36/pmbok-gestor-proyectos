<?php

use App\Models\Enums\Fase;
use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Models\Riesgo;
use App\Models\User;
use App\Services\Planificacion\EntregablesPlanificacion;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 9: pantalla de la aprobación (FR-025; contracts/rutas-http.md → aprobacion).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    $this->actingAs($this->gerente);
    Planificacion::completa($this->proyecto);
    app(EntregablesPlanificacion::class)->sincronizar($this->proyecto);
});

it('muestra las comprobaciones y la confirmación con las consecuencias y el foco en Cancelar', function () {
    $this->get(route('planificacion.aprobacion.create', $this->proyecto))
        ->assertOk()
        ->assertSeeText('Los entregables previos de la Planificación están completos')
        ->assertSeeText('Cumple')
        ->assertSeeText('¿Aprobar la planificación y congelar las líneas base?')
        ->assertSeeText('Se guarda la versión 1 de las líneas base de alcance, cronograma y costo.')
        ->assertSee('autofocus', false)
        ->assertSeeText('Sí, aprobar y congelar las líneas base');
});

it('sin todas las comprobaciones no ofrece confirmar', function () {
    Riesgo::query()->delete();
    app(EntregablesPlanificacion::class)->sincronizar($this->proyecto);

    $this->get(route('planificacion.aprobacion.create', $this->proyecto))
        ->assertOk()
        ->assertSeeText('Falta')
        ->assertSeeText('Corrige lo que falta para poder aprobar la planificación.')
        ->assertDontSeeText('Sí, aprobar y congelar las líneas base');

    $this->post(route('planificacion.aprobacion.store', $this->proyecto))
        ->assertRedirect(route('planificacion.aprobacion.create', $this->proyecto))
        ->assertSessionHasErrors('aprobacion');
});

it('aprueba y vuelve al resumen con el aviso', function () {
    $this->post(route('planificacion.aprobacion.store', $this->proyecto))
        ->assertRedirect(route('planificacion.resumen', $this->proyecto))
        ->assertSessionHas('status', 'Planificación aprobada: las líneas base de alcance, cronograma y costo quedan congeladas.');

    expect(LineaBase::query()->count())->toBe(3);

    $this->get(route('planificacion.resumen', $this->proyecto))
        ->assertOk()
        ->assertSeeText('Líneas base aprobadas')
        ->assertSeeText('9 de 9 entregables de la Planificación completos.');

    $this->get(route('planificacion.aprobacion.create', $this->proyecto))
        ->assertRedirect(route('planificacion.resumen', $this->proyecto));
});
