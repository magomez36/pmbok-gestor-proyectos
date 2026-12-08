<?php

use App\Models\Comunicacion;
use App\Models\Enums\Fase;
use App\Models\Interesado;
use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 7: validación de la comunicación (FR-023; data-model.md → Comunicacion).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    $this->rosa = Interesado::factory()->create(['proyecto_id' => $this->proyecto->id]);
    $this->actingAs($this->gerente);
    $this->formulario = fn (array $cambios = []) => ['informacion' => 'Informe de avance', 'interesado_ids' => [$this->rosa->id], 'metodo' => 'Correo', 'frecuencia' => 'Quincenal', 'formato' => 'Informe', 'responsable_miembro_id' => '', ...$cambios];
});

it('valida la comunicación con mensajes en español junto a cada campo', function (array $datos, string $campo, string $mensaje) {
    $this->from(route('planificacion.comunicaciones.create', $this->proyecto))
        ->post(route('planificacion.comunicaciones.store', $this->proyecto), ($this->formulario)($datos))
        ->assertRedirect(route('planificacion.comunicaciones.create', $this->proyecto))
        ->assertSessionHasErrors([$campo => $mensaje]);

    expect(Comunicacion::query()->count())->toBe(0);
})->with([
    'sin información' => [['informacion' => ''], 'informacion', 'El campo información que se comunica es obligatorio.'],
    'información larga' => [['informacion' => str_repeat('a', 501)], 'informacion', 'El campo información que se comunica no debe tener más de 500 caracteres.'],
    'sin audiencia' => [['interesado_ids' => []], 'interesado_ids', 'Elige al menos un interesado de la audiencia.'],
    'sin método' => [['metodo' => ''], 'metodo', 'El campo método es obligatorio.'],
    'sin frecuencia' => [['frecuencia' => ''], 'frecuencia', 'El campo frecuencia es obligatorio.'],
    'formato largo' => [['formato' => str_repeat('a', 151)], 'formato', 'El campo formato no debe tener más de 150 caracteres.'],
]);

it('guarda la comunicación válida', function () {
    $this->post(route('planificacion.comunicaciones.store', $this->proyecto), ($this->formulario)())
        ->assertRedirect(route('planificacion.comunicaciones.index', $this->proyecto))
        ->assertSessionHas('status', 'Comunicación registrada.');

    expect(Comunicacion::query()->first()->interesado_ids)->toBe([$this->rosa->id]);
});
