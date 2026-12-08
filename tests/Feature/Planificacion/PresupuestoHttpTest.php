<?php

use App\Models\ActaConstitucion;
use App\Models\Enums\Fase;
use App\Models\PartidaPresupuesto;
use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 4: pantallas del presupuesto (FR-017; contracts/rutas-http.md → presupuesto).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    $this->actingAs($this->gerente);
});

it('muestra el estado vacío', function () {
    $this->get(route('planificacion.presupuesto.index', $this->proyecto))
        ->assertOk()
        ->assertSeeText('Todavía no hay partidas en el presupuesto.')
        ->assertSeeText('Registrar la primera partida');
});

it('muestra las partidas por categoría y los totales en dólares', function () {
    Planificacion::completa($this->proyecto);
    ActaConstitucion::factory()->create(['proyecto_id' => $this->proyecto->id, 'presupuesto_preliminar_centavos' => 3_000_000]);

    $this->get(route('planificacion.presupuesto.index', $this->proyecto))
        ->assertOk()
        ->assertSeeTextInOrder(['Personal', 'Equipo de desarrollo', '$ 25.000,00', 'Software y licencias', 'Licencias', 'Desarrollo', '$ 5.000,00', 'Reserva de contingencia'])
        ->assertSeeText('Presupuesto hasta la conclusión (BAC)')
        ->assertSeeText('$ 30.000,00')
        ->assertSeeText('$ 3.000,00')
        ->assertSeeText('$ 33.000,00')
        ->assertSeeText('$ 3.000,00 por encima del presupuesto preliminar del acta ($ 30.000,00).')
        ->assertSeeText('El valor planificado de las actividades coincide con el BAC.');
});

it('registra, edita y elimina una partida', function () {
    $this->post(route('planificacion.presupuesto.store', $this->proyecto), Planificacion::formularioDePartida())
        ->assertRedirect(route('planificacion.presupuesto.index', $this->proyecto))
        ->assertSessionHas('status', 'Partida registrada.');

    $partida = PartidaPresupuesto::query()->first();

    $this->get(route('planificacion.presupuesto.edit', [$this->proyecto, $partida->id]))
        ->assertOk()
        ->assertSee('value="25000,00"', false)
        ->assertSeeText('Sí, eliminar la partida');

    $this->delete(route('planificacion.presupuesto.destroy', [$this->proyecto, $partida->id]))
        ->assertRedirect(route('planificacion.presupuesto.index', $this->proyecto))
        ->assertSessionHas('status', 'Partida eliminada.');
});
