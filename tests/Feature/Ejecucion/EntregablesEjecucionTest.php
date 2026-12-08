<?php

use App\Models\EntregableProducto;
use App\Models\Enums\EstadoEntregableProducto;
use App\Models\Enums\Fase;
use App\Models\Incidente;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Tarea;
use App\Models\User;
use App\Services\Ejecucion\EntregablesEjecucion;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 007, FR-003; data-model.md → "Entregables de la fase de Ejecución"; research D-03.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Ejecucion)->create();
    Auth::login($this->gerente);
    $this->entregables = app(EntregablesEjecucion::class);
});

function evaluacionEjecucion(Proyecto $proyecto): array
{
    return array_map(fn (array $e) => [$e['cumple'], $e['motivo']], app(EntregablesEjecucion::class)->evaluar($proyecto));
}

it('da los cuatro por pendientes con su motivo en un proyecto sin ejecución', function () {
    expect(evaluacionEjecucion($this->proyecto))->toBe([
        Ejecucion::TAREAS => [false, 'Todavía no hay tareas.'],
        Ejecucion::TRABAJO => [false, 'Todavía no hay horas registradas.'],
        Ejecucion::INCIDENTES => [false, 'Todavía no hay incidentes registrados.'],
        Ejecucion::ENTREGAS => [false, 'Todavía no hay entregables al cliente.'],
    ]);
});

it('exige responsable en todas las tareas', function () {
    Tarea::factory()->create(['proyecto_id' => $this->proyecto->id, 'responsable_miembro_id' => 'm1']);
    Tarea::factory()->count(2)->create(['proyecto_id' => $this->proyecto->id, 'responsable_miembro_id' => null]);

    expect(evaluacionEjecucion($this->proyecto)[Ejecucion::TAREAS])->toBe([false, '2 tareas sin responsable.']);
});

it('exige que todos los entregables al cliente estén presentados o aceptados', function () {
    EntregableProducto::factory()->create(['proyecto_id' => $this->proyecto->id, 'estado' => EstadoEntregableProducto::Aceptado]);
    EntregableProducto::factory()->create(['proyecto_id' => $this->proyecto->id, 'estado' => EstadoEntregableProducto::Rechazado]);

    expect(evaluacionEjecucion($this->proyecto)[Ejecucion::ENTREGAS])->toBe([false, '1 entregable sin presentar.']);

    EntregableProducto::query()->where('estado', 'rechazado')->update(['estado' => EstadoEntregableProducto::Presentado->value]);

    expect(evaluacionEjecucion($this->proyecto)[Ejecucion::ENTREGAS])->toBe([true, null]);
});

it('completa y reabre al sincronizar, con una entrada por cambio de estado', function () {
    $tarea = Tarea::factory()->create(['proyecto_id' => $this->proyecto->id, 'responsable_miembro_id' => 'm1']);
    RegistroHoras::factory()->create(['proyecto_id' => $this->proyecto->id, 'tarea_id' => $tarea->id]);
    Incidente::factory()->create(['proyecto_id' => $this->proyecto->id, 'tarea_id' => $tarea->id]);
    $this->entregables->sincronizar($this->proyecto);
    $this->entregables->sincronizar($this->proyecto);

    expect(Ejecucion::cuenta('portafolio.entregable.completado'))->toBe(3)
        ->and(Ejecucion::entregableCompleto($this->proyecto, Ejecucion::TRABAJO))->toBeTrue();

    RegistroHoras::query()->delete();
    $this->entregables->sincronizar($this->proyecto);

    expect(Ejecucion::entregableCompleto($this->proyecto, Ejecucion::TRABAJO))->toBeFalse()
        ->and(Ejecucion::cuenta('portafolio.entregable.reabierto'))->toBe(1);
});
