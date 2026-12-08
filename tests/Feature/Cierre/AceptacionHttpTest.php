<?php

use App\Models\EntregableProducto;
use App\Models\Enums\Fase;
use App\Models\SolicitudCambio;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Cierre\Soporte\Cierre;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 009, historia 1; contracts/rutas-http.md → aceptación.

beforeEach(function () {
    Ejecucion::fijarHora();
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    ['proyecto' => $this->proyecto] = Cierre::proyecto($this->gerente);
});

it('lista los entregables, las solicitudes pendientes y no ofrece el formulario', function () {
    Cierre::entregableAceptado($this->proyecto, 'Portal publicado');
    EntregableProducto::factory()->presentado()->create(['proyecto_id' => $this->proyecto->id, 'nombre' => 'Manual de usuario']);
    SolicitudCambio::factory()->enAnalisis()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'SC-04', 'titulo' => 'Ampliar el plazo de pruebas']);

    $this->actingAs($this->gerente)->get(route('cierre.aceptacion.show', $this->proyecto))
        ->assertOk()
        ->assertSee('Aceptación formal')
        ->assertSee('Portal publicado')->assertSee('Aceptado')
        ->assertSee('Manual de usuario')->assertSee('Presentado')
        ->assertSee('SC-04')->assertSee('Ampliar el plazo de pruebas')
        ->assertSee('Hay 1 entregable sin aceptar: Manual de usuario.')
        ->assertDontSee('name="aceptado_por"', false);
});

it('ofrece el formulario cuando todo está aceptado y registra la aceptación', function () {
    Cierre::entregableAceptado($this->proyecto);

    $this->actingAs($this->gerente)->get(route('cierre.aceptacion.show', $this->proyecto))
        ->assertOk()->assertSee('name="aceptado_por"', false);

    $this->post(route('cierre.aceptacion.store', $this->proyecto), Cierre::aceptacion())
        ->assertRedirect(route('cierre.aceptacion.show', $this->proyecto))
        ->assertSessionHas('status', 'Aceptación formal registrada.');

    $this->get(route('cierre.aceptacion.show', $this->proyecto))
        ->assertSee('Aceptada por Rosa Vega (Sponsor) el 15/03/2027: 1 entregable.')
        ->assertDontSee('name="aceptado_por"', false);
});

it('muestra los errores junto al campo y conserva lo escrito', function () {
    Cierre::entregableAceptado($this->proyecto);

    $this->actingAs($this->gerente)->from(route('cierre.aceptacion.show', $this->proyecto))
        ->post(route('cierre.aceptacion.store', $this->proyecto), Cierre::aceptacion(['rol' => '', 'fecha' => '2027-03-16']))
        ->assertRedirect(route('cierre.aceptacion.show', $this->proyecto))
        ->assertSessionHasErrors(['rol', 'fecha'])
        ->assertSessionHasInput('aceptado_por', 'Rosa Vega');
});

it('vuelve con el motivo si la condición dejó de cumplirse', function () {
    Cierre::entregableAceptado($this->proyecto);
    SolicitudCambio::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'SC-05']);

    $this->actingAs($this->gerente)->post(route('cierre.aceptacion.store', $this->proyecto), Cierre::aceptacion())
        ->assertRedirect(route('cierre.aceptacion.show', $this->proyecto))
        ->assertSessionHasErrors(['cierre' => 'Hay 1 solicitud de cambio pendiente: SC-05.']);
});

it('muestra el estado vacío sin entregables al cliente', function () {
    $this->actingAs($this->gerente)->get(route('cierre.aceptacion.show', $this->proyecto))
        ->assertOk()->assertSee('Todavía no hay entregables al cliente');
});

it('queda en solo lectura fuera de la fase de Cierre', function () {
    ['proyecto' => $proyecto] = Cierre::proyecto($this->gerente, Fase::SeguimientoControl, 'PRY-902');
    Cierre::entregableAceptado($proyecto);

    $this->actingAs($this->gerente)->get(route('cierre.aceptacion.show', $proyecto))
        ->assertOk()->assertSee('Solo lectura')
        ->assertSee('el cierre se prepara en la fase de Cierre')
        ->assertDontSee('name="aceptado_por"', false);

    $this->post(route('cierre.aceptacion.store', $proyecto), Cierre::aceptacion())
        ->assertRedirect(route('cierre.aceptacion.show', $proyecto))
        ->assertSessionHasErrors('cierre');
});
