<?php

use App\Models\Comunicacion;
use App\Models\Enums\Fase;
use App\Models\Interesado;
use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 7: pantallas del plan de comunicaciones (FR-023; contracts/rutas-http.md → comunicaciones).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    $this->actingAs($this->gerente);
});

it('remite al registro de interesados si no hay ninguno', function () {
    $this->get(route('planificacion.comunicaciones.index', $this->proyecto))
        ->assertOk()
        ->assertSeeText('Todavía no hay interesados registrados.')
        ->assertSee(route('inicio.interesados.index', $this->proyecto), false);

    $this->get(route('planificacion.comunicaciones.create', $this->proyecto))
        ->assertRedirect(route('planificacion.comunicaciones.index', $this->proyecto))
        ->assertSessionHasErrors(['planificacion' => 'Registra antes a los interesados del proyecto: son la audiencia de las comunicaciones.']);
});

it('muestra el estado vacío con interesados', function () {
    Interesado::factory()->create(['proyecto_id' => $this->proyecto->id]);

    $this->get(route('planificacion.comunicaciones.index', $this->proyecto))
        ->assertOk()
        ->assertSeeText('Todavía no hay comunicaciones en el plan.')
        ->assertSeeText('Registrar la primera comunicación');
});

it('lista las comunicaciones con la audiencia por nombre y ofrece el grupo de casillas', function () {
    $rosa = Interesado::factory()->create(['proyecto_id' => $this->proyecto->id, 'nombre' => 'Rosa Vega']);
    Comunicacion::factory()->create(['proyecto_id' => $this->proyecto->id, 'informacion' => 'Informe de avance', 'interesado_ids' => [$rosa->id]]);

    $this->get(route('planificacion.comunicaciones.index', $this->proyecto))
        ->assertOk()
        ->assertSeeTextInOrder(['Informe de avance', 'Rosa Vega', 'Reunión virtual', 'Quincenal']);

    $this->get(route('planificacion.comunicaciones.create', $this->proyecto))
        ->assertOk()
        ->assertSee('<fieldset', false)
        ->assertSee('name="interesado_ids[]"', false)
        ->assertSeeText('Rosa Vega');
});
