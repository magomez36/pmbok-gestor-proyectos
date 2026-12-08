<?php

use App\Http\Controllers\Inicio\AprobacionActaController;
use App\Models\ActaConstitucion;
use App\Models\Enums\EstadoActa;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Inicio\ActaConstitucionService;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Inicio\Soporte\Inicio;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 004, historia 2: registro y retirada de la aprobación del sponsor desde las pantallas (FR-004 a FR-007;
// research D-01, D-02, D-11).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create(['name' => 'Ana Torres']);
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create(['codigo' => 'PRY-100']);
    $this->actingAs($this->gerente);
    $this->servicio = app(ActaConstitucionService::class);
});

it('el formulario muestra quién aprueba (el sponsor y su cargo) y pide solo la fecha y el comentario', function () {
    $this->servicio->crear($this->proyecto, Inicio::datosDeActa());

    $this->get(route('inicio.acta.aprobacion.create', $this->proyecto))
        ->assertOk()
        ->assertSee('Quién aprueba')
        ->assertSee('Rosa Vega')
        ->assertSee('Vicerrectora académica')
        ->assertSee('name="fecha_aprobacion"', false)
        ->assertSee('name="comentario"', false)
        ->assertDontSee('name="aprobada_por"', false);
});

it('registra la aprobación y la ficha muestra el mismo día que escribió el gerente', function () {
    $this->servicio->crear($this->proyecto, Inicio::datosDeActa());

    $this->post(route('inicio.acta.aprobacion.store', $this->proyecto), ['fecha_aprobacion' => '2026-11-30', 'comentario' => 'Aprobada en el comité de dirección.'])
        ->assertRedirect(route('inicio.acta.show', $this->proyecto))
        ->assertSessionHas('status', 'Aprobación del sponsor registrada. El entregable del acta está completo.');

    $this->get(route('inicio.acta.show', $this->proyecto))
        ->assertOk()
        ->assertSee('Aprobada')
        ->assertSee('Rosa Vega (Vicerrectora académica)')
        ->assertSee('>30/11/2026</time>', false)
        ->assertSee('Aprobada en el comité de dirección.')
        ->assertSee('Ana Torres')
        ->assertSee('Retirar la aprobación…')
        ->assertDontSee('Editar el acta');

    expect(Inicio::entregableCompleto($this->proyecto, Inicio::CLAVE_ACTA))->toBeTrue();
});

it('con el acta ya aprobada no muestra el formulario de nuevo ni deja editarla', function () {
    $acta = $this->servicio->crear($this->proyecto, Inicio::datosDeActa());
    $this->servicio->aprobar($acta, '2026-11-30', 'Comité.');

    $this->get(route('inicio.acta.aprobacion.create', $this->proyecto))
        ->assertRedirect(route('inicio.acta.show', $this->proyecto))
        ->assertSessionHasErrors(['acta' => ActaConstitucionService::MENSAJE_YA_APROBADA]);
    $this->get(route('inicio.acta.edit', $this->proyecto))
        ->assertSessionHasErrors(['acta' => ActaConstitucionService::MENSAJE_APROBADA_NO_EDITABLE]);
    $this->post(route('inicio.acta.aprobacion.store', $this->proyecto), ['fecha_aprobacion' => '2026-12-01', 'comentario' => 'Otra vez.'])
        ->assertSessionHasErrors(['acta' => ActaConstitucionService::MENSAJE_YA_APROBADA]);
});

it('sin acta, la aprobación lleva a la ficha con el motivo', function () {
    $this->get(route('inicio.acta.aprobacion.create', $this->proyecto))
        ->assertRedirect(route('inicio.acta.show', $this->proyecto))
        ->assertSessionHasErrors(['acta' => AprobacionActaController::MENSAJE_SIN_ACTA]);
});

it('pide confirmación antes de retirar la aprobación y, al confirmar, el acta vuelve a borrador', function () {
    $acta = $this->servicio->crear($this->proyecto, Inicio::datosDeActa());
    $this->servicio->aprobar($acta, '2026-11-30', 'Comité.');

    $this->get(route('inicio.acta.aprobacion.confirmar-retirada', $this->proyecto))
        ->assertOk()
        ->assertSee('¿Retirar la aprobación del acta?')
        ->assertSee('Sí, retirar la aprobación')
        ->assertSee('action="'.route('inicio.acta.aprobacion.retirar', $this->proyecto).'"', false);

    $this->post(route('inicio.acta.aprobacion.retirar', $this->proyecto))
        ->assertRedirect(route('inicio.acta.edit', $this->proyecto))
        ->assertSessionHas('status', 'Aprobación retirada: el acta vuelve a borrador.');

    expect(ActaConstitucion::query()->sole()->estado)->toBe(EstadoActa::Borrador)
        ->and(Inicio::entregableCompleto($this->proyecto, Inicio::CLAVE_ACTA))->toBeFalse();
});

it('con el acta en borrador no se puede retirar la aprobación', function () {
    $this->servicio->crear($this->proyecto, Inicio::datosDeActa());

    $this->get(route('inicio.acta.aprobacion.confirmar-retirada', $this->proyecto))
        ->assertSessionHasErrors(['acta' => ActaConstitucionService::MENSAJE_NO_APROBADA]);
    $this->post(route('inicio.acta.aprobacion.retirar', $this->proyecto))
        ->assertSessionHasErrors(['acta' => ActaConstitucionService::MENSAJE_NO_APROBADA]);
});
