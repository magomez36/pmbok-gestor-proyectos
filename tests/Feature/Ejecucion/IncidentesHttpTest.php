<?php

use App\Http\Controllers\Ejecucion\IncidenteController;
use App\Models\Enums\EstadoIncidente;
use App\Models\Enums\Fase;
use App\Models\Incidente;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 007, historia 4: formularios y pantalla de incidentes (FR-015 a FR-017).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Ejecucion::fijarHora();
    $this->gerente = User::factory()->gerente()->create();
    ['proyecto' => $this->proyecto, 'partes' => $partes] = Ejecucion::proyecto($this->gerente);
    [$this->ana] = $partes['miembros'];
    $this->actingAs($this->gerente);
});

afterEach(fn () => CarbonImmutable::setTestNow());

function formularioIncidente(object $test, array $cambios = []): array
{
    return ['titulo' => 'Caída del portal', 'descripcion' => 'No carga la portada.', 'prioridad' => 'critica', 'responsable_miembro_id' => $test->ana->id,
        'tarea_id' => '', 'reportado_por_cliente' => 'si', ...$cambios];
}

it('muestra el estado vacío y registra un incidente', function () {
    $this->get(route('ejecucion.incidentes.index', $this->proyecto))->assertOk()->assertSee('Todavía no hay incidentes registrados.');
    $this->get(route('ejecucion.incidentes.create', $this->proyecto))->assertOk()->assertSee('¿Quién lo reportó?');

    $this->post(route('ejecucion.incidentes.store', $this->proyecto), formularioIncidente($this))
        ->assertRedirect(route('ejecucion.incidentes.index', $this->proyecto))
        ->assertSessionHas('status', 'Incidente INC-01 registrado.');

    $this->get(route('ejecucion.incidentes.index', $this->proyecto))->assertOk()
        ->assertSeeInOrder(['Incidentes abiertos o en proceso', '1', 'Abiertos reportados por el cliente', '1'])
        ->assertSeeInOrder(['INC-01', 'Caída del portal', 'Crítica', 'Abierto', 'Ana Ruiz', 'por el cliente']);
});

it('valida el formulario junto a cada campo', function (array $cambios, string $campo) {
    $this->from(route('ejecucion.incidentes.create', $this->proyecto))
        ->post(route('ejecucion.incidentes.store', $this->proyecto), formularioIncidente($this, $cambios))
        ->assertRedirect(route('ejecucion.incidentes.create', $this->proyecto))
        ->assertSessionHasErrors($campo);
})->with([
    'sin título' => [['titulo' => ''], 'titulo'],
    'sin descripción' => [['descripcion' => ''], 'descripcion'],
    'prioridad desconocida' => [['prioridad' => 'urgente'], 'prioridad'],
    'sin responsable' => [['responsable_miembro_id' => ''], 'responsable_miembro_id'],
    'sin quién lo reportó' => [['reportado_por_cliente' => ''], 'reportado_por_cliente'],
]);

it('edita, resuelve con su resolución y reabre desde la pantalla del incidente', function () {
    $incidente = Incidente::factory()->create(['proyecto_id' => $this->proyecto->id, 'responsable_miembro_id' => $this->ana->id, 'codigo' => 'INC-01']);

    $this->get(route('ejecucion.incidentes.edit', [$this->proyecto, $incidente->id]))->assertOk()
        ->assertSee('Cambiar el estado')->assertSee('En proceso')->assertSee('Resuelto');

    $this->put(route('ejecucion.incidentes.update', [$this->proyecto, $incidente->id]), formularioIncidente($this, ['titulo' => 'Nuevo título']))
        ->assertSessionHas('status', 'Incidente INC-01 actualizado.');

    $this->from(route('ejecucion.incidentes.edit', [$this->proyecto, $incidente->id]))
        ->patch(route('ejecucion.incidentes.estado', [$this->proyecto, $incidente->id]), ['estado' => 'resuelto', 'resolucion' => ''])
        ->assertRedirect(route('ejecucion.incidentes.edit', [$this->proyecto, $incidente->id]))
        ->assertSessionHasErrors('resolucion');

    $this->patch(route('ejecucion.incidentes.estado', [$this->proyecto, $incidente->id]), ['estado' => 'resuelto', 'resolucion' => 'Reinicio del servidor.'])
        ->assertSessionHas('status', 'Incidente INC-01: Resuelto.');
    $this->get(route('ejecucion.incidentes.index', $this->proyecto))->assertSee('Reinicio del servidor.');

    $this->patch(route('ejecucion.incidentes.estado', [$this->proyecto, $incidente->id]), ['estado' => 'abierto']);
    expect($incidente->fresh()->estado)->toBe(EstadoIncidente::Abierto);
});

it('pide registrar el equipo antes del primer incidente', function () {
    $vacio = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Ejecucion)->create();

    $this->get(route('ejecucion.incidentes.create', $vacio))
        ->assertRedirect(route('ejecucion.incidentes.index', $vacio))
        ->assertSessionHasErrors(['ejecucion' => IncidenteController::SIN_EQUIPO]);
    expect(MiembroEquipo::query()->where('proyecto_id', $vacio->id)->count())->toBe(0);
});
