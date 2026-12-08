<?php

use App\Models\Enums\Fase;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 1: validación del enfoque (FR-004; data-model.md → PlanProyecto.enfoque, PlanProyecto.justificacion_enfoque).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    $this->actingAs($this->gerente);
});

it('valida el enfoque con mensajes en español junto a cada campo', function (array $datos, string $campo, string $mensaje) {
    $this->from(route('planificacion.enfoque.edit', $this->proyecto))
        ->put(route('planificacion.enfoque.update', $this->proyecto), [...['enfoque' => 'agil', 'justificacion_enfoque' => 'Requisitos cambiantes.'], ...$datos])
        ->assertRedirect(route('planificacion.enfoque.edit', $this->proyecto))
        ->assertSessionHasErrors([$campo => $mensaje]);

    expect(PlanProyecto::query()->count())->toBe(0);
})->with([
    'sin enfoque' => [['enfoque' => ''], 'enfoque', 'El campo enfoque de desarrollo es obligatorio.'],
    'enfoque desconocido' => [['enfoque' => 'cascada'], 'enfoque', 'El valor elegido en enfoque de desarrollo no es válido.'],
    'sin justificación' => [['justificacion_enfoque' => ' '], 'justificacion_enfoque', 'El campo justificación del enfoque es obligatorio.'],
    'justificación larga' => [['justificacion_enfoque' => str_repeat('a', 2001)], 'justificacion_enfoque', 'El campo justificación del enfoque no debe tener más de 2000 caracteres.'],
]);

it('guarda el enfoque válido', function () {
    $this->put(route('planificacion.enfoque.update', $this->proyecto), ['enfoque' => 'hibrido', 'justificacion_enfoque' => 'Parte regulada y parte exploratoria.'])
        ->assertRedirect(route('planificacion.enfoque.edit', $this->proyecto))
        ->assertSessionHas('status', 'Enfoque de desarrollo guardado.');

    expect(PlanProyecto::query()->first()->enfoque->value)->toBe('hibrido');
});
