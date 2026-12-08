<?php

use App\Models\Enums\EstadoTarea;
use App\Models\Tarea;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 007, FR-004 y FR-006: validación del formulario de tarea y del control "Mover a".

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Ejecucion::fijarHora();
    $this->gerente = User::factory()->gerente()->create();
    ['proyecto' => $this->proyecto] = Ejecucion::proyecto($this->gerente);
    $this->actingAs($this->gerente);
});

afterEach(fn () => CarbonImmutable::setTestNow());

function formularioTarea(array $cambios = []): array
{
    return ['titulo' => 'Diseñar la base de datos', 'descripcion' => '', 'actividad_id' => '', 'elemento_alcance_id' => '', 'responsable_miembro_id' => '',
        'inicio_planificado' => '2027-03-15', 'fin_planificado' => '2027-03-20', 'porcentaje_avance' => '40', 'estado' => 'en_progreso', ...$cambios];
}

it('guarda una tarea válida y vuelve al tablero', function () {
    $this->post(route('ejecucion.tareas.store', $this->proyecto), formularioTarea())
        ->assertRedirect(route('ejecucion.tareas.index', $this->proyecto))
        ->assertSessionHas('status', 'Tarea «Diseñar la base de datos» creada.');

    $tarea = Tarea::query()->sole();
    expect($tarea->porcentaje_avance)->toBe(40)
        ->and($tarea->estado)->toBe(EstadoTarea::EnProgreso)
        ->and($tarea->inicio_planificado->toIso8601ZuluString())->toBe('2027-03-15T00:00:00Z');
});

it('rechaza los datos no válidos con el error junto al campo', function (array $cambios, string $campo) {
    $this->from(route('ejecucion.tareas.create', $this->proyecto))
        ->post(route('ejecucion.tareas.store', $this->proyecto), formularioTarea($cambios))
        ->assertRedirect(route('ejecucion.tareas.create', $this->proyecto))
        ->assertSessionHasErrors($campo);

    expect(Tarea::query()->count())->toBe(0);
})->with([
    'sin título' => [['titulo' => ''], 'titulo'],
    'título largo' => [['titulo' => str_repeat('a', 151)], 'titulo'],
    'avance mayor que 100' => [['porcentaje_avance' => '120'], 'porcentaje_avance'],
    'avance decimal' => [['porcentaje_avance' => '4,5'], 'porcentaje_avance'],
    'fin antes del inicio' => [['fin_planificado' => '2027-03-01'], 'fin_planificado'],
    'estado desconocido' => [['estado' => 'bloqueada'], 'estado'],
    'descripción larga' => [['descripcion' => str_repeat('a', 2001)], 'descripcion'],
]);

it('mueve una tarea de columna desde el tablero', function () {
    $tarea = Tarea::factory()->create(['proyecto_id' => $this->proyecto->id, 'estado' => EstadoTarea::PorHacer, 'inicio_real' => null, 'titulo' => 'Mover']);

    $this->patch(route('ejecucion.tareas.mover', [$this->proyecto, $tarea->id]), ['estado' => 'hecha'])
        ->assertRedirect(route('ejecucion.tareas.index', $this->proyecto).'#tarea-'.$tarea->id)
        ->assertSessionHas('status', 'Tarea «Mover» movida a Hecha.');

    expect($tarea->fresh()->estado)->toBe(EstadoTarea::Hecha);
});

it('rechaza un estado no válido al mover', function () {
    $tarea = Tarea::factory()->create(['proyecto_id' => $this->proyecto->id]);

    $this->patch(route('ejecucion.tareas.mover', [$this->proyecto, $tarea->id]), ['estado' => 'x'])->assertSessionHasErrors('estado');
});
