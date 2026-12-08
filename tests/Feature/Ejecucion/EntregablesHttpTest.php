<?php

use App\Models\EntregableProducto;
use App\Models\Enums\EstadoEntregableProducto;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 007, historia 5: pantalla y formularios de los entregables al cliente (FR-018 a FR-020).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Ejecucion::fijarHora();
    $this->gerente = User::factory()->gerente()->create();
    ['proyecto' => $this->proyecto] = Ejecucion::proyecto($this->gerente);
    $this->actingAs($this->gerente);
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('crea, presenta, rechaza con motivo, vuelve a presentar y acepta desde la pantalla', function () {
    $this->get(route('ejecucion.entregables.index', $this->proyecto))->assertOk()->assertSee('Todavía no hay entregables al cliente.');

    $this->post(route('ejecucion.entregables.store', $this->proyecto), ['nombre' => 'Manual de usuario', 'descripcion' => '', 'elemento_alcance_id' => ''])
        ->assertSessionHas('status', 'Entregable «Manual de usuario» creado.');
    $entregable = EntregableProducto::query()->sole();

    $this->get(route('ejecucion.entregables.index', $this->proyecto))->assertSee('En trabajo')->assertSee('Presentar al cliente');
    $this->post(route('ejecucion.entregables.presentar', [$this->proyecto, $entregable->id]))
        ->assertSessionHas('status', 'Entregable «Manual de usuario» presentado al cliente.');

    $this->get(route('ejecucion.entregables.decision.create', [$this->proyecto, $entregable->id]))->assertOk()->assertSee('Decisión del cliente');
    $this->from(route('ejecucion.entregables.decision.create', [$this->proyecto, $entregable->id]))
        ->post(route('ejecucion.entregables.decision.store', [$this->proyecto, $entregable->id]), ['resultado' => 'rechazado', 'decidido_por' => 'Rosa Vega', 'motivo' => ''])
        ->assertRedirect(route('ejecucion.entregables.decision.create', [$this->proyecto, $entregable->id]))
        ->assertSessionHasErrors('motivo');

    $this->post(route('ejecucion.entregables.decision.store', [$this->proyecto, $entregable->id]), ['resultado' => 'rechazado', 'decidido_por' => 'Rosa Vega', 'motivo' => 'Faltan capturas.'])
        ->assertSessionHas('status', 'Entregable «Manual de usuario» rechazado: vuelve a trabajo.');
    $this->get(route('ejecucion.entregables.index', $this->proyecto))
        ->assertSee('Rechazado (vuelve a trabajo)')
        ->assertSeeInOrder(['Historial', 'Manual de usuario', '15/03/2027', 'Rechazado', 'Rosa Vega', 'Faltan capturas.']);
    $this->get(route('ejecucion.entregables.edit', [$this->proyecto, $entregable->id]))->assertOk()->assertSee('Faltan capturas.');

    $this->post(route('ejecucion.entregables.presentar', [$this->proyecto, $entregable->id]));
    $this->post(route('ejecucion.entregables.decision.store', [$this->proyecto, $entregable->id]), ['resultado' => 'aceptado', 'decidido_por' => 'Rosa Vega'])
        ->assertSessionHas('status', 'Entregable «Manual de usuario» aceptado por el cliente.');

    expect($entregable->fresh()->estado)->toBe(EstadoEntregableProducto::Aceptado);
    $this->get(route('ejecucion.entregables.index', $this->proyecto))->assertSee('Aceptado')->assertDontSee('Presentar al cliente');
});

it('no abre la decisión de un entregable sin presentar ni la edición de uno presentado', function () {
    $entregable = EntregableProducto::factory()->create(['proyecto_id' => $this->proyecto->id]);
    $this->get(route('ejecucion.entregables.decision.create', [$this->proyecto, $entregable->id]))
        ->assertRedirect(route('ejecucion.entregables.index', $this->proyecto))->assertSessionHasErrors('ejecucion');

    $entregable->forceFill(['estado' => EstadoEntregableProducto::Presentado, 'presentaciones' => [['presentado_en' => '2027-03-10T10:00:00Z', 'resultado' => null, 'decidido_en' => null, 'decidido_por' => null, 'motivo' => null]]])->save();
    $this->get(route('ejecucion.entregables.edit', [$this->proyecto, $entregable->id]))
        ->assertRedirect(route('ejecucion.entregables.index', $this->proyecto))->assertSessionHasErrors('ejecucion');
    $this->post(route('ejecucion.entregables.presentar', [$this->proyecto, $entregable->id]))->assertSessionHasErrors('entregable');
    $this->delete(route('ejecucion.entregables.destroy', [$this->proyecto, $entregable->id]))->assertSessionHasErrors('entregable');
});

it('edita y elimina un entregable sin presentar', function () {
    $entregable = EntregableProducto::factory()->create(['proyecto_id' => $this->proyecto->id, 'nombre' => 'Borrador']);

    $this->get(route('ejecucion.entregables.edit', [$this->proyecto, $entregable->id]))->assertOk()->assertSee('Eliminar…');
    $this->put(route('ejecucion.entregables.update', [$this->proyecto, $entregable->id]), ['nombre' => 'Informe', 'descripcion' => '', 'elemento_alcance_id' => ''])
        ->assertSessionHas('status', 'Entregable «Informe» actualizado.');
    $this->delete(route('ejecucion.entregables.destroy', [$this->proyecto, $entregable->id]))->assertSessionHas('status', 'Entregable «Informe» eliminado.');
});

it('valida el nombre y la persona que decide', function () {
    $this->from(route('ejecucion.entregables.create', $this->proyecto))
        ->post(route('ejecucion.entregables.store', $this->proyecto), ['nombre' => ''])->assertSessionHasErrors('nombre');

    $entregable = EntregableProducto::factory()->create(['proyecto_id' => $this->proyecto->id, 'estado' => EstadoEntregableProducto::Presentado,
        'presentaciones' => [['presentado_en' => '2027-03-10T10:00:00Z', 'resultado' => null, 'decidido_en' => null, 'decidido_por' => null, 'motivo' => null]]]);
    $this->post(route('ejecucion.entregables.decision.store', [$this->proyecto, $entregable->id]), ['resultado' => 'aceptado', 'decidido_por' => ''])
        ->assertSessionHasErrors('decidido_por');
});
