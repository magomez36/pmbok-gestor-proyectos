<?php

use App\Models\User;
use App\Services\Ejecucion\AvanceActividades;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 007, historia 2: pantalla de avance del cronograma e hitos (FR-008, FR-009).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Ejecucion::fijarHora();
    $this->gerente = User::factory()->gerente()->create();
    ['proyecto' => $this->proyecto, 'partes' => $partes] = Ejecucion::proyecto($this->gerente);
    [$this->analisis, , $this->hito] = $partes['actividades'];
    $this->actingAs($this->gerente);
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('muestra el avance de las actividades y los hitos pendientes', function () {
    $this->analisis->forceFill(['porcentaje_avance' => 40, 'inicio_real' => CarbonImmutable::parse('2027-03-02', 'UTC')])->save();

    $this->get(route('ejecucion.hitos.index', $this->proyecto))->assertOk()
        ->assertSee('Avance del cronograma')
        ->assertSeeInOrder(['Análisis', '40 %', '02/03/2027'])
        ->assertSee('Hito: portal listo')
        ->assertSee('Pendiente')
        ->assertSee(route('ejecucion.hitos.edit', [$this->proyecto, $this->hito->id]));
});

it('registra el cumplimiento de un hito desde su formulario', function () {
    $this->get(route('ejecucion.hitos.edit', [$this->proyecto, $this->hito->id]))->assertOk()->assertSee('¿Se cumplió el hito?');

    $this->put(route('ejecucion.hitos.update', [$this->proyecto, $this->hito->id]), ['cumplido' => 'si', 'fecha' => '2027-03-15'])
        ->assertRedirect(route('ejecucion.hitos.index', $this->proyecto))
        ->assertSessionHas('status', 'Hito «Hito: portal listo» cumplido.');

    expect($this->hito->fresh()->hito_cumplido_en->toDateString())->toBe('2027-03-15');

    $this->get(route('ejecucion.hitos.index', $this->proyecto))->assertSee('Cumplido el');
});

it('exige la fecha si se cumplió y rechaza una fecha futura junto al campo', function () {
    $this->from(route('ejecucion.hitos.edit', [$this->proyecto, $this->hito->id]))
        ->put(route('ejecucion.hitos.update', [$this->proyecto, $this->hito->id]), ['cumplido' => 'si', 'fecha' => ''])
        ->assertSessionHasErrors('fecha');

    $this->from(route('ejecucion.hitos.edit', [$this->proyecto, $this->hito->id]))
        ->put(route('ejecucion.hitos.update', [$this->proyecto, $this->hito->id]), ['cumplido' => 'si', 'fecha' => '2027-03-16'])
        ->assertRedirect(route('ejecucion.hitos.edit', [$this->proyecto, $this->hito->id]))
        ->assertSessionHasErrors('fecha');
});

it('desmarca el cumplimiento', function () {
    $this->hito->forceFill(['hito_cumplido_en' => CarbonImmutable::parse('2027-03-10', 'UTC'), 'porcentaje_avance' => 100])->save();

    $this->put(route('ejecucion.hitos.update', [$this->proyecto, $this->hito->id]), ['cumplido' => 'no'])
        ->assertSessionHas('status', 'Hito «Hito: portal listo» pendiente.');

    expect($this->hito->fresh()->hito_cumplido_en)->toBeNull();
});

it('responde 404 al editar una actividad que no es un hito', function () {
    $this->get(route('ejecucion.hitos.edit', [$this->proyecto, $this->analisis->id]))->assertNotFound();
});

it('rechaza en el formulario una fecha de cumplimiento futura', function () {
    $this->from(route('ejecucion.hitos.edit', [$this->proyecto, $this->hito->id]))
        ->put(route('ejecucion.hitos.update', [$this->proyecto, $this->hito->id]), ['cumplido' => 'si', 'fecha' => '2027-03-16'])
        ->assertSessionHasErrors(['fecha' => AvanceActividades::MENSAJE_FECHA_FUTURA]);
});
