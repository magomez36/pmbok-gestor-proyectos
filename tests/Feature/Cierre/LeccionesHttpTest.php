<?php

use App\Models\Enums\Fase;
use App\Models\LeccionAprendida;
use App\Models\User;
use App\Services\Cierre\LeccionesCierre;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Cierre\Soporte\Cierre;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 009, historia 3; contracts/rutas-http.md → lecciones.

beforeEach(function () {
    Ejecucion::fijarHora();
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    ['proyecto' => $this->proyecto] = Cierre::proyecto($this->gerente);
});

it('muestra las lecciones por fase, el acceso al registro de la 008 y la consolidación', function () {
    Cierre::leccion($this->proyecto, ['titulo' => 'Medir cada semana', 'es_positiva' => true, 'categoria' => 'gestion']);
    Cierre::leccion($this->proyecto, ['fase' => Fase::Cierre, 'titulo' => 'Cerrar antes los contratos', 'es_positiva' => false]);

    $this->actingAs($this->gerente)->get(route('cierre.lecciones.index', $this->proyecto))
        ->assertOk()
        ->assertSeeInOrder(['Seguimiento y control', 'Medir cada semana', 'Cierre', 'Cerrar antes los contratos'])
        ->assertSee('Lo que funcionó')->assertSee('Lo que mejorar')
        ->assertSee('Gestión')
        ->assertSee('2 sin consolidar')
        ->assertSee(route('control.lecciones.create', $this->proyecto), false)
        ->assertSee('Consolidar las lecciones…');
});

it('consolida las lecciones', function () {
    Cierre::leccion($this->proyecto);

    $this->actingAs($this->gerente)->post(route('cierre.lecciones.consolidar', $this->proyecto))
        ->assertRedirect(route('cierre.lecciones.index', $this->proyecto))
        ->assertSessionHas('status', 'Lecciones aprendidas consolidadas.');

    expect(LeccionAprendida::query()->sole()->consolidada)->toBeTrue();

    $this->get(route('cierre.lecciones.index', $this->proyecto))->assertSee('Consolidada');
});

it('muestra el estado vacío y no deja consolidar sin lecciones', function () {
    $this->actingAs($this->gerente)->get(route('cierre.lecciones.index', $this->proyecto))
        ->assertOk()->assertSee('Todavía no hay lecciones aprendidas')->assertDontSee('Consolidar las lecciones…');

    $this->post(route('cierre.lecciones.consolidar', $this->proyecto))
        ->assertSessionHasErrors(['cierre' => LeccionesCierre::MENSAJE_SIN_LECCIONES]);
});

it('queda en solo lectura fuera de la fase de Cierre', function () {
    ['proyecto' => $proyecto] = Cierre::proyecto($this->gerente, Fase::Ejecucion, 'PRY-904');
    Cierre::leccion($proyecto);

    $this->actingAs($this->gerente)->get(route('cierre.lecciones.index', $proyecto))
        ->assertOk()->assertSee('Solo lectura')->assertDontSee('Consolidar las lecciones…');
});
