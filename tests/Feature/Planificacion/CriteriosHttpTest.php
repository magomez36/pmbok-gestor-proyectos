<?php

use App\Models\Enums\Fase;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 8: pantallas de los criterios (FR-024; contracts/rutas-http.md → criterios).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    $this->actingAs($this->gerente);
});

it('pide antes el enfoque', function () {
    $this->get(route('planificacion.criterios.index', $this->proyecto))
        ->assertOk()
        ->assertSeeText('Elige antes el enfoque de desarrollo');
});

it('muestra las dos tablas con sus estados vacíos', function () {
    PlanProyecto::factory()->create(['proyecto_id' => $this->proyecto->id, 'criterios_calidad' => [], 'criterios_aceptacion' => []]);

    $this->get(route('planificacion.criterios.index', $this->proyecto))
        ->assertOk()
        ->assertSeeText('Todavía no hay criterios de calidad.')
        ->assertSeeText('Todavía no hay criterios de aceptación.');
});

it('lista los criterios y ofrece editarlos y eliminarlos', function () {
    PlanProyecto::factory()->create(['proyecto_id' => $this->proyecto->id]);

    $this->get(route('planificacion.criterios.index', $this->proyecto))
        ->assertOk()
        ->assertSeeTextInOrder(['Disponibilidad del sistema', 'Tiempo en línea mensual', '≥ 99 %'])
        ->assertSeeText('El sponsor firma el acta de aceptación de cada entregable.');

    $this->get(route('planificacion.criterios.edit', [$this->proyecto, 'calidad', 0]))
        ->assertOk()
        ->assertSee('value="Disponibilidad del sistema"', false)
        ->assertSeeText('Sí, eliminar el criterio');

    $this->delete(route('planificacion.criterios.destroy', [$this->proyecto, 'calidad', 0]).'?original='.urlencode('Disponibilidad del sistema'))
        ->assertRedirect(route('planificacion.criterios.index', $this->proyecto))
        ->assertSessionHas('status', 'Criterio de calidad eliminado.');
});

it('responde 404 a un tipo o una posición que no existen', function () {
    PlanProyecto::factory()->create(['proyecto_id' => $this->proyecto->id]);

    $this->get(route('planificacion.criterios.create', [$this->proyecto, 'riesgo']))->assertNotFound();
    $this->get(route('planificacion.criterios.edit', [$this->proyecto, 'calidad', 9]))->assertNotFound();
});
