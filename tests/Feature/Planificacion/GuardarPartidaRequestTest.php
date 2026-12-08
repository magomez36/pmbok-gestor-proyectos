<?php

use App\Models\Enums\Fase;
use App\Models\PartidaPresupuesto;
use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 4: validación de la partida (FR-016; data-model.md → PartidaPresupuesto).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    $this->actingAs($this->gerente);
});

it('valida la partida con mensajes en español junto a cada campo', function (array $datos, string $campo, string $mensaje) {
    $this->from(route('planificacion.presupuesto.create', $this->proyecto))
        ->post(route('planificacion.presupuesto.store', $this->proyecto), Planificacion::formularioDePartida($datos))
        ->assertRedirect(route('planificacion.presupuesto.create', $this->proyecto))
        ->assertSessionHasErrors([$campo => $mensaje]);

    expect(PartidaPresupuesto::query()->count())->toBe(0);
})->with([
    'sin categoría' => [['categoria' => ''], 'categoria', 'El campo categoría es obligatorio.'],
    'sin descripción' => [['descripcion' => ''], 'descripcion', 'El campo descripción es obligatorio.'],
    'descripción larga' => [['descripcion' => str_repeat('a', 501)], 'descripcion', 'El campo descripción no debe tener más de 500 caracteres.'],
    'importe cero' => [['monto' => '0'], 'monto', 'Escribe un importe mayor que cero en dólares con coma decimal, por ejemplo 1500,00.'],
    'importe no válido' => [['monto' => '25.5'], 'monto', 'Escribe un importe mayor que cero en dólares con coma decimal, por ejemplo 1500,00.'],
    'reserva sin sí o no' => [['es_reserva' => 'quizá'], 'es_reserva', 'El valor elegido en reserva de contingencia no es válido.'],
]);

it('guarda el importe en centavos y la reserva como booleano', function () {
    $this->post(route('planificacion.presupuesto.store', $this->proyecto), Planificacion::formularioDePartida(['monto' => '1.234,56', 'es_reserva' => 'si', 'categoria' => 'contingencia']))
        ->assertRedirect(route('planificacion.presupuesto.index', $this->proyecto));

    $partida = PartidaPresupuesto::query()->first();

    expect($partida->monto_centavos)->toBe(123_456)->and($partida->es_reserva)->toBeTrue()->and($partida->actividad_id)->toBeNull();
});
