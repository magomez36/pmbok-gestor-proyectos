<?php

use App\Models\Enums\Fase;
use App\Models\LeccionAprendida;
use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 009, historia 5; FR-015, FR-016; contracts/rutas-http.md → biblioteca.

beforeEach(function () {
    Ejecucion::fijarHora();
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $propio = Proyecto::factory()->paraGerente($this->gerente)->cerrado()->create(['codigo' => 'PRY-970', 'nombre' => 'Portal de becas']);
    $ajeno = Proyecto::factory()->paraGerente(User::factory()->gerente()->create())->cerrado()->create(['codigo' => 'PRY-971', 'nombre' => 'Sistema de nómina']);
    LeccionAprendida::factory()->consolidada()->create(['proyecto_id' => $propio->id, 'fase' => Fase::Cierre, 'titulo' => 'Migrar los datos por lotes', 'es_positiva' => true, 'categoria' => 'tecnica']);
    LeccionAprendida::factory()->consolidada()->create(['proyecto_id' => $ajeno->id, 'fase' => Fase::Ejecucion, 'titulo' => 'Demostraciones quincenales', 'es_positiva' => false, 'categoria' => 'interesados']);
});

it('muestra a un gerente las lecciones sin identificar los proyectos ajenos', function () {
    $this->actingAs($this->gerente)->get(route('cierre.biblioteca'))
        ->assertOk()
        ->assertSee('Biblioteca de lecciones aprendidas')
        ->assertSee('Migrar los datos por lotes')->assertSee('PRY-970')->assertSee('Portal de becas')
        ->assertSee('Demostraciones quincenales')->assertSee('Otro proyecto del portafolio')
        ->assertDontSee('PRY-971')->assertDontSee('Sistema de nómina')
        ->assertSee('Lo que funcionó')->assertSee('Lo que mejorar')
        ->assertSee('Técnica');
});

it('muestra al Superadmin todos los proyectos', function () {
    $this->actingAs(User::factory()->superadmin()->create())->get(route('cierre.biblioteca'))
        ->assertOk()->assertSee('PRY-970')->assertSee('PRY-971')->assertDontSee('Otro proyecto del portafolio');
});

it('filtra y explica cuando no hay resultados', function () {
    $this->actingAs($this->gerente)->get(route('cierre.biblioteca', ['tipo' => 'mejorar']))
        ->assertOk()->assertSee('Demostraciones quincenales')->assertDontSee('Migrar los datos por lotes')->assertSee('Quitar filtros');

    $this->get(route('cierre.biblioteca', ['q' => 'inexistente']))
        ->assertOk()->assertSee('No hay lecciones con estos filtros');
});

it('rechaza filtros que no existen', function () {
    $this->actingAs($this->gerente)->get(route('cierre.biblioteca', ['tipo' => 'otro', 'fase' => 'nada']))
        ->assertRedirect(route('cierre.biblioteca'))
        ->assertSessionHasErrors(['tipo', 'fase']);
});

it('pide iniciar sesión', function () {
    $this->get(route('cierre.biblioteca'))->assertRedirect(route('login'));
});
