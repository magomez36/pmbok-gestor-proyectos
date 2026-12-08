<?php

use App\Models\ElementoAlcance;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 5: pantallas de la matriz RACI (FR-019; contracts/rutas-http.md → raci; research D-15).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    $this->actingAs($this->gerente);
});

it('pide antes elementos de primer nivel y equipo', function () {
    $this->get(route('planificacion.raci.index', $this->proyecto))
        ->assertOk()
        ->assertSeeText('La matriz RACI necesita elementos de primer nivel en el alcance y miembros en el equipo.');
});

it('muestra la matriz como tabla con cabeceras de fila y columna, celdas en texto y el estado de cada fila', function () {
    $partes = Planificacion::completa($this->proyecto);
    ElementoAlcance::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => '2', 'nombre' => 'App']);

    $this->get(route('planificacion.raci.index', $this->proyecto))
        ->assertOk()
        ->assertSee('<th scope="col">', false)
        ->assertSee('<th scope="row">', false)
        ->assertSeeTextInOrder(['Ana Ruiz', 'Luis Mora', '1 Portal', 'A · Aprobador', 'R · Responsable', 'Completa', '2 App', 'Sin rol', 'Falta el Aprobador y un Responsable'])
        ->assertSeeText('Responsable: hace el trabajo.')
        ->assertSeeText('2 elementos de primer nivel y 2 miembros del equipo; 1 fila incompleta');
});

it('edita los roles de una fila con una selección por miembro y muestra el error de dos Aprobadores', function () {
    $partes = Planificacion::completa($this->proyecto);
    [$ana, $luis] = $partes['miembros'];

    $this->get(route('planificacion.raci.edit', [$this->proyecto, $partes['raiz']->id]))
        ->assertOk()
        ->assertSee('name="roles['.$ana->id.']"', false)
        ->assertSee('name="roles['.$luis->id.']"', false);

    $this->from(route('planificacion.raci.edit', [$this->proyecto, $partes['raiz']->id]))
        ->put(route('planificacion.raci.update', [$this->proyecto, $partes['raiz']->id]), ['roles' => [$ana->id => 'A', $luis->id => 'A']])
        ->assertRedirect(route('planificacion.raci.edit', [$this->proyecto, $partes['raiz']->id]))
        ->assertSessionHasErrors(['roles' => 'Cada elemento tiene como máximo un Aprobador.']);

    // Tras el error, el formulario conserva los roles elegidos.
    $this->get(route('planificacion.raci.edit', [$this->proyecto, $partes['raiz']->id]))
        ->assertSee('<option value="A" selected', false);

    $this->put(route('planificacion.raci.update', [$this->proyecto, $partes['raiz']->id]), ['roles' => [$ana->id => 'A', $luis->id => 'C']])
        ->assertRedirect(route('planificacion.raci.index', $this->proyecto))
        ->assertSessionHas('status', 'Roles RACI guardados.');
});

it('responde 404 a un elemento que no es de primer nivel o es de otro proyecto', function () {
    $partes = Planificacion::completa($this->proyecto);

    $this->get(route('planificacion.raci.edit', [$this->proyecto, $partes['paquete']->id]))->assertNotFound();
    $this->get(route('planificacion.raci.edit', [$this->proyecto, ElementoAlcance::factory()->create()->id]))->assertNotFound();
});

it('valida que cada rol sea R, A, C o I', function () {
    $partes = Planificacion::completa($this->proyecto);

    $this->from(route('planificacion.raci.edit', [$this->proyecto, $partes['raiz']->id]))
        ->put(route('planificacion.raci.update', [$this->proyecto, $partes['raiz']->id]), ['roles' => [$partes['miembros'][0]->id => 'X']])
        ->assertSessionHasErrors(['roles' => 'Cada rol debe ser R, A, C, I o ninguno.']);
});
