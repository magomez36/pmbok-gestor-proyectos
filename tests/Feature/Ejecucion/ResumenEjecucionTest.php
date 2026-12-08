<?php

use App\Models\EntregableProducto;
use App\Models\Enums\EstadoEntregableProducto;
use App\Models\Enums\EstadoIncidente;
use App\Models\Enums\EstadoTarea;
use App\Models\Incidente;
use App\Models\Tarea;
use App\Models\User;
use App\Services\Ejecucion\EntregablesEjecucion;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 007, historia 6: resumen de la ejecución (FR-023) y accesos desde el detalle del proyecto (FR-024; docs/contratos.md §8).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Ejecucion::fijarHora();
    $this->gerente = User::factory()->gerente()->create();
    ['proyecto' => $this->proyecto, 'partes' => $this->partes] = Ejecucion::proyecto($this->gerente);
    $this->actingAs($this->gerente);
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('lista los cuatro entregables de la fase con lo que falta y las cifras clave', function () {
    $this->get(route('ejecucion.resumen', $this->proyecto))->assertOk()
        ->assertSee('0 de 4 entregables de la Ejecución completos.')
        ->assertSeeInOrder(['Tareas con responsable, estado y avance', 'Pendiente', 'Todavía no hay tareas.'])
        ->assertSeeInOrder(['Registro de incidentes', '(opcional)'])
        ->assertSee(route('ejecucion.entregables.index', $this->proyecto));
});

it('cuenta las tareas por estado, los incidentes abiertos y los entregables aceptados', function () {
    $id = ['proyecto_id' => $this->proyecto->id];
    Tarea::factory()->create([...$id, 'estado' => EstadoTarea::Hecha, 'responsable_miembro_id' => $this->partes['miembros'][0]->id]);
    Tarea::factory()->create([...$id, 'estado' => EstadoTarea::EnProgreso, 'responsable_miembro_id' => $this->partes['miembros'][0]->id]);
    Incidente::factory()->create([...$id, 'estado' => EstadoIncidente::EnProceso, 'reportado_por_cliente' => true]);
    Incidente::factory()->create([...$id, 'estado' => EstadoIncidente::Cerrado, 'reportado_por_cliente' => true]);
    EntregableProducto::factory()->create([...$id, 'estado' => EstadoEntregableProducto::Aceptado, 'aceptado_en' => now()]);
    EntregableProducto::factory()->create([...$id, 'estado' => EstadoEntregableProducto::Rechazado]);
    Auth::login($this->gerente);
    app(EntregablesEjecucion::class)->sincronizar($this->proyecto);

    $this->get(route('ejecucion.resumen', $this->proyecto))->assertOk()
        ->assertSee('2 de 4 entregables de la Ejecución completos.')
        ->assertSeeInOrder(['Tareas hechas', '1 de 2', '0 por hacer, 1 en progreso y 0 en revisión.'])
        ->assertSeeInOrder(['Incidentes abiertos', '1', '1 reportados por el cliente.'])
        ->assertSeeInOrder(['Entregables aceptados', '1 de 2', '0 presentados y 1 rechazados.'])
        ->assertSee('1 entregable sin presentar.');
});

it('enlaza desde el detalle del proyecto con el resumen y su estado', function () {
    $this->get(route('proyectos.show', $this->proyecto))->assertOk()
        ->assertSee('href="'.route('ejecucion.resumen', $this->proyecto).'"', false)
        ->assertSeeText('Tareas, horas, costos, incidentes y entregables al cliente.');

    Tarea::factory()->create(['proyecto_id' => $this->proyecto->id, 'responsable_miembro_id' => 'x']);
    Auth::login($this->gerente);
    app(EntregablesEjecucion::class)->sincronizar($this->proyecto);

    $this->get(route('proyectos.show', $this->proyecto))->assertSeeText('1 de 4 entregables de la Ejecución completos.');
});

it('la tarjeta la ve el Superadmin y no otro gerente', function () {
    $this->actingAs(User::factory()->superadmin()->create())->get(route('proyectos.show', $this->proyecto))
        ->assertOk()->assertSee(route('ejecucion.resumen', $this->proyecto), false);

    $this->actingAs(User::factory()->gerente()->create())->get(route('proyectos.show', $this->proyecto))->assertNotFound();
});
