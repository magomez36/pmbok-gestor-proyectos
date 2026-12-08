<?php

use App\Models\Actividad;
use App\Models\Enums\Fase;
use App\Models\PartidaPresupuesto;
use App\Models\Proyecto;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 3: vista de Gantt y formulario de actividades (FR-014; contracts/rutas-http.md → cronograma; research D-14).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    $this->actingAs($this->gerente);
});

it('muestra el estado vacío', function () {
    $this->get(route('planificacion.cronograma.index', $this->proyecto))
        ->assertOk()
        ->assertSeeText('Todavía no hay actividades en el cronograma.')
        ->assertSeeText('Crear la primera actividad');
});

it('muestra el Gantt con la información de las barras también en texto', function () {
    $partes = Planificacion::completa($this->proyecto);

    $respuesta = $this->get(route('planificacion.cronograma.index', $this->proyecto))->assertOk();

    $respuesta->assertSeeText('3 actividades, 1 hito, del 01/03/2027 al 09/04/2027, en orden de inicio')
        ->assertSeeTextInOrder(['Análisis', '01/03/2027', '10/03/2027', '10 días', 'Desarrollo', '11/03/2027', '09/04/2027', '30 días', 'Análisis (fin a inicio)', 'Hito: portal listo', 'Hito'])
        ->assertSee('aria-hidden="true"', false)
        ->assertSee('style="margin-inline-start: 25%; inline-size: 75%"', false)
        ->assertSeeText('◆')
        ->assertSeeText('mar 2027')
        ->assertSeeText('$ 20.000,00');
});

it('avisa de dependencias incumplidas y de valor planificado distinto del BAC', function () {
    $partes = Planificacion::completa($this->proyecto);
    Actividad::query()->whereKey($partes['actividades'][0]->id)->update(['fin_planificado' => CarbonImmutable::parse('2027-03-15', 'UTC')]);
    PartidaPresupuesto::factory()->create(['proyecto_id' => $this->proyecto->id, 'monto_centavos' => 100_000]);

    $this->get(route('planificacion.cronograma.index', $this->proyecto))
        ->assertOk()
        ->assertSeeText('«Desarrollo» depende de «Análisis» (fin a inicio) y no puede empezar antes del 15/03/2027.')
        ->assertSeeText('El valor planificado de las actividades ($ 30.000,00) no coincide con el BAC del presupuesto ($ 31.000,00): faltan $ 1.000,00 por repartir.');
});

it('ofrece filas de dependencia: las existentes más una vacía, como mínimo tres', function () {
    $partes = Planificacion::completa($this->proyecto);

    $this->get(route('planificacion.cronograma.create', $this->proyecto))
        ->assertOk()
        ->assertSee('name="dependencias[2][actividad_id]"', false)
        ->assertDontSee('name="dependencias[3][actividad_id]"', false);

    $this->get(route('planificacion.cronograma.edit', [$this->proyecto, $partes['actividades'][2]->id]))
        ->assertOk()
        ->assertSee('value="Hito: portal listo"', false)
        ->assertSee('name="dependencias[2][actividad_id]"', false)
        ->assertSeeText('Sí, eliminar la actividad');

    // «Desarrollo» es predecesora del hito y tiene una partida: se explica en lugar de ofrecer eliminarla.
    $this->get(route('planificacion.cronograma.edit', [$this->proyecto, $partes['actividades'][1]->id]))
        ->assertOk()
        ->assertSeeText('No se puede eliminar: es predecesora de «Hito: portal listo»; tiene 1 partida del presupuesto.');
});

it('crea una actividad y vuelve al Gantt con el aviso', function () {
    $this->post(route('planificacion.cronograma.store', $this->proyecto), Planificacion::formularioDeActividad())
        ->assertRedirect(route('planificacion.cronograma.index', $this->proyecto))
        ->assertSessionHas('status', 'Actividad creada.');
});

it('responde 404 a una actividad de otro proyecto', function () {
    $this->get(route('planificacion.cronograma.edit', [$this->proyecto, Actividad::factory()->create()->id]))->assertNotFound();
});
