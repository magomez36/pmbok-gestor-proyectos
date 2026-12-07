<?php

use App\Models\ElementoAlcance;
use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\Enums\Fase;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 2: validación del elemento del alcance (FR-007; data-model.md → ElementoAlcance).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    PlanProyecto::factory()->enfoque(EnfoqueDesarrollo::Hibrido)->create(['proyecto_id' => $this->proyecto->id]);
    $this->actingAs($this->gerente);
});

it('valida el elemento con mensajes en español junto a cada campo', function (array $datos, string $campo, string $mensaje) {
    $this->from(route('planificacion.alcance.create', $this->proyecto))
        ->post(route('planificacion.alcance.store', $this->proyecto), Planificacion::formularioDeElemento($datos))
        ->assertRedirect(route('planificacion.alcance.create', $this->proyecto))
        ->assertSessionHasErrors([$campo => $mensaje]);

    expect(ElementoAlcance::query()->count())->toBe(0);
})->with([
    'sin tipo' => [['tipo' => ''], 'tipo', 'El campo tipo es obligatorio.'],
    'tipo desconocido' => [['tipo' => 'tarea'], 'tipo', 'El valor elegido en tipo no es válido.'],
    'sin código' => [['codigo' => ''], 'codigo', 'El campo código es obligatorio.'],
    'código largo' => [['codigo' => str_repeat('1', 21)], 'codigo', 'El campo código no debe tener más de 20 caracteres.'],
    'código con espacios' => [['codigo' => '1 2'], 'codigo', 'El código solo puede tener letras, números, puntos y guiones (por ejemplo 1.2.1 o HU-07).'],
    'sin nombre' => [['nombre' => ''], 'nombre', 'El campo nombre es obligatorio.'],
    'descripción larga' => [['descripcion' => str_repeat('a', 2001)], 'descripcion', 'El campo descripción no debe tener más de 2000 caracteres.'],
    'orden cero' => [['orden' => '0'], 'orden', 'El campo orden debe ser al menos 1.'],
    'puntos 101' => [['tipo' => 'historia', 'estimacion_puntos' => '101'], 'estimacion_puntos', 'El campo estimación en puntos debe estar entre 1 y 100.'],
    'demasiados criterios' => [['criterios_aceptacion' => implode("\n", range(1, 21))], 'criterios_aceptacion', 'Escribe como mucho 20 criterios de aceptación, uno por línea.'],
]);

it('guarda los tipos correctos y un criterio por línea', function () {
    $this->post(route('planificacion.alcance.store', $this->proyecto), Planificacion::formularioDeElemento(['criterios_aceptacion' => "Funciona en móvil.\n\n Pasa axe. "]))
        ->assertRedirect(route('planificacion.alcance.index', $this->proyecto));

    $elemento = ElementoAlcance::query()->first();

    expect($elemento->orden)->toBe(1)
        ->and($elemento->descripcion)->toBeNull()
        ->and($elemento->criterios_aceptacion)->toBe(['Funciona en móvil.', 'Pasa axe.']);
});

it('devuelve al formulario con lo escrito si el código ya existe', function () {
    ElementoAlcance::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => '1']);

    $this->from(route('planificacion.alcance.create', $this->proyecto))
        ->post(route('planificacion.alcance.store', $this->proyecto), Planificacion::formularioDeElemento(['nombre' => 'Otro']))
        ->assertRedirect(route('planificacion.alcance.create', $this->proyecto))
        ->assertSessionHasErrors(['codigo' => 'Ya hay un elemento con el código «1» en el proyecto.'])
        ->assertSessionHasInput('nombre', 'Otro');
});
