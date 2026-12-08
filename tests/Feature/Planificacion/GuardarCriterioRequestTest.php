<?php

use App\Models\Enums\Fase;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 8: validación de los criterios (FR-024; data-model.md → PlanProyecto.criterios_calidad, .criterios_aceptacion).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    PlanProyecto::factory()->create(['proyecto_id' => $this->proyecto->id, 'criterios_calidad' => [], 'criterios_aceptacion' => []]);
    $this->actingAs($this->gerente);
});

it('valida un criterio de calidad', function (array $datos, string $campo, string $mensaje) {
    $this->from(route('planificacion.criterios.create', [$this->proyecto, 'calidad']))
        ->post(route('planificacion.criterios.store', [$this->proyecto, 'calidad']), [...['descripcion' => 'Disponibilidad', 'metrica' => 'Tiempo en línea', 'objetivo' => '99 %'], ...$datos])
        ->assertRedirect(route('planificacion.criterios.create', [$this->proyecto, 'calidad']))
        ->assertSessionHasErrors([$campo => $mensaje]);
})->with([
    'sin descripción' => [['descripcion' => ''], 'descripcion', 'El campo descripción es obligatorio.'],
    'sin métrica' => [['metrica' => ''], 'metrica', 'El campo métrica es obligatorio.'],
    'objetivo largo' => [['objetivo' => str_repeat('a', 501)], 'objetivo', 'El campo objetivo no debe tener más de 500 caracteres.'],
]);

it('un criterio de aceptación solo necesita la descripción', function () {
    $this->post(route('planificacion.criterios.store', [$this->proyecto, 'aceptacion']), ['descripcion' => 'El sponsor firma la aceptación.'])
        ->assertRedirect(route('planificacion.criterios.index', $this->proyecto))
        ->assertSessionHas('status', 'Criterio de aceptación añadido.');

    expect(PlanProyecto::query()->first()->criterios_aceptacion)->toBe([['descripcion' => 'El sponsor firma la aceptación.']]);
});
