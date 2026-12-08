<?php

use App\Models\ElementoAlcance;
use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\Enums\Fase;
use App\Models\Enums\TipoElementoAlcance as T;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 2: pantallas del alcance (FR-009; contracts/rutas-http.md → alcance).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    $this->actingAs($this->gerente);
});

it('pide elegir antes el enfoque', function () {
    $this->get(route('planificacion.alcance.index', $this->proyecto))
        ->assertOk()
        ->assertSeeText('Elige antes el enfoque de desarrollo')
        ->assertSee(route('planificacion.enfoque.edit', $this->proyecto), false);
});

it('muestra el estado vacío con el enfoque elegido', function () {
    PlanProyecto::factory()->create(['proyecto_id' => $this->proyecto->id]);

    $this->get(route('planificacion.alcance.index', $this->proyecto))
        ->assertOk()
        ->assertSeeText('Todavía no hay elementos del alcance.')
        ->assertSeeText('Crear el primer elemento');
});

it('muestra la EDT como listas anidadas con código, tipo y nivel', function () {
    PlanProyecto::factory()->create(['proyecto_id' => $this->proyecto->id]);
    $raiz = ElementoAlcance::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => '1', 'nombre' => 'Portal', 'orden' => 1]);
    ElementoAlcance::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => '1.1', 'nombre' => 'Formularios', 'tipo' => T::PaqueteTrabajo, 'padre_id' => $raiz->id, 'nivel' => 2, 'orden' => 1]);

    $respuesta = $this->get(route('planificacion.alcance.index', $this->proyecto))->assertOk();

    $respuesta->assertSeeTextInOrder(['1', 'Portal', 'Entregable', 'Nivel 1', '1.1', 'Formularios', 'Paquete de trabajo', 'Nivel 2'])
        ->assertSee('<ul', false)
        ->assertSeeText('2 elementos del alcance')
        ->assertSee(route('planificacion.alcance.create', $this->proyecto).'?padre='.$raiz->id, false);
});

it('muestra el backlog con los puntos de cada épica y marca lo que no encaja con el enfoque', function () {
    PlanProyecto::factory()->enfoque(EnfoqueDesarrollo::Agil)->create(['proyecto_id' => $this->proyecto->id]);
    $epica = ElementoAlcance::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'E1', 'tipo' => T::Epica]);
    ElementoAlcance::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'HU-01', 'tipo' => T::Historia, 'padre_id' => $epica->id, 'nivel' => 2, 'estimacion_puntos' => 5]);
    ElementoAlcance::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => '9', 'tipo' => T::Entregable]);

    $this->get(route('planificacion.alcance.index', $this->proyecto))
        ->assertOk()
        ->assertSeeText('5 puntos en total')
        ->assertSeeText('No encaja con el enfoque ágil');
});

it('propone el padre y solo los tipos del enfoque en el formulario', function () {
    PlanProyecto::factory()->enfoque(EnfoqueDesarrollo::Agil)->create(['proyecto_id' => $this->proyecto->id]);
    $epica = ElementoAlcance::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'E1', 'tipo' => T::Epica, 'nombre' => 'Citas']);

    $this->get(route('planificacion.alcance.create', $this->proyecto).'?padre='.$epica->id)
        ->assertOk()
        ->assertSee('value="'.$epica->id.'" selected', false)
        ->assertSee('value="historia"', false)
        ->assertDontSee('value="paquete_trabajo"', false);
});

it('ofrece editar y eliminar con confirmación', function () {
    PlanProyecto::factory()->create(['proyecto_id' => $this->proyecto->id]);
    $elemento = ElementoAlcance::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => '1', 'nombre' => 'Portal']);

    $this->get(route('planificacion.alcance.edit', [$this->proyecto, $elemento->id]))
        ->assertOk()
        ->assertSee('value="Portal"', false)
        ->assertSeeText('Sí, eliminar el elemento');

    $this->delete(route('planificacion.alcance.destroy', [$this->proyecto, $elemento->id]))
        ->assertRedirect(route('planificacion.alcance.index', $this->proyecto))
        ->assertSessionHas('status', 'Elemento del alcance eliminado.');
});

it('muestra el alcance en lectura cuando la planificación está aprobada', function () {
    PlanProyecto::factory()->aprobado()->create(['proyecto_id' => $this->proyecto->id]);
    $elemento = ElementoAlcance::factory()->create(['proyecto_id' => $this->proyecto->id]);

    $this->get(route('planificacion.alcance.index', $this->proyecto))
        ->assertOk()
        ->assertSeeText('Solo lectura')
        ->assertSeeText('Solicitudes de cambio')
        ->assertDontSeeText('Crear un elemento');

    $this->get(route('planificacion.alcance.edit', [$this->proyecto, $elemento->id]))
        ->assertRedirect(route('planificacion.alcance.index', $this->proyecto));
});
