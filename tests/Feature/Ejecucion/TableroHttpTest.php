<?php

use App\Models\Enums\EstadoTarea;
use App\Models\Enums\Fase;
use App\Models\Tarea;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 007, historia 1: FR-006 (tablero accesible), estados vacíos y modo lectura.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Ejecucion::fijarHora();
    $this->gerente = User::factory()->gerente()->create();
    ['proyecto' => $this->proyecto, 'partes' => $this->partes] = Ejecucion::proyecto($this->gerente);
    $this->actingAs($this->gerente);
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('muestra el estado vacío con la acción de crear las tareas del cronograma', function () {
    $this->get(route('ejecucion.tareas.index', $this->proyecto))->assertOk()
        ->assertSee('Todavía no hay tareas.')
        ->assertSee('Crear las tareas del cronograma')
        ->assertSee(route('ejecucion.tareas.generar', $this->proyecto));
});

it('crea las tareas desde el cronograma desde el tablero', function () {
    $this->post(route('ejecucion.tareas.generar', $this->proyecto))
        ->assertRedirect(route('ejecucion.tareas.index', $this->proyecto))
        ->assertSessionHas('status', '2 tareas creadas desde el cronograma.');
});

it('muestra cada columna con su recuento y cada tarjeta en texto con el control para moverla', function () {
    [$ana] = $this->partes['miembros'];
    [$analisis] = $this->partes['actividades'];
    $tarea = Tarea::factory()->create([
        'proyecto_id' => $this->proyecto->id, 'actividad_id' => $analisis->id, 'responsable_miembro_id' => $ana->id, 'titulo' => 'Redactar requisitos',
        'estado' => EstadoTarea::EnProgreso, 'porcentaje_avance' => 40,
        'inicio_planificado' => CarbonImmutable::parse('2027-03-01', 'UTC'), 'fin_planificado' => CarbonImmutable::parse('2027-03-10', 'UTC'),
    ]);

    $this->get(route('ejecucion.tareas.index', $this->proyecto))->assertOk()
        ->assertSeeInOrder(['Por hacer', '0 tareas', 'En progreso', '1 tarea', 'En revisión', 'Hecha'])
        ->assertSee('Redactar requisitos')
        ->assertSee('Análisis')
        ->assertSee('Ana Ruiz')
        ->assertSee('40 %')
        ->assertSee('01/03/2027')
        ->assertSee('Mover a')
        ->assertSee(route('ejecucion.tareas.mover', [$this->proyecto, $tarea->id]))
        ->assertSee('id="tarea-'.$tarea->id.'"', false);
});

it('muestra el tablero en modo lectura fuera de las fases de trabajo', function () {
    Tarea::factory()->create(['proyecto_id' => $this->proyecto->id, 'titulo' => 'Solo leer']);
    $this->proyecto->forceFill(['fase' => Fase::Planificacion])->save();

    $this->get(route('ejecucion.tareas.index', $this->proyecto))->assertOk()
        ->assertSee('Solo lectura')
        ->assertSee('Solo leer')
        ->assertDontSee('Mover a')
        ->assertDontSee('Crear una tarea');
});

it('redirige al tablero con el motivo si se intenta crear fuera de fase', function () {
    $this->proyecto->forceFill(['fase' => Fase::Cierre])->save();

    $this->get(route('ejecucion.tareas.create', $this->proyecto))
        ->assertRedirect(route('ejecucion.tareas.index', $this->proyecto))
        ->assertSessionHasErrors('ejecucion');
});

it('muestra el formulario de edición con el diálogo de eliminar', function () {
    $tarea = Tarea::factory()->create(['proyecto_id' => $this->proyecto->id, 'titulo' => 'Editar']);

    $this->get(route('ejecucion.tareas.edit', [$this->proyecto, $tarea->id]))->assertOk()
        ->assertSee('Editar la tarea')
        ->assertSee('Eliminar…');

    $this->delete(route('ejecucion.tareas.destroy', [$this->proyecto, $tarea->id]))
        ->assertRedirect(route('ejecucion.tareas.index', $this->proyecto));
    expect(Tarea::query()->count())->toBe(0);
});
