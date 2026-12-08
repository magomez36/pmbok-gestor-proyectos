<?php

use App\Models\Enums\Fase;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\Riesgo;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 6: validación del riesgo (FR-020; data-model.md → Riesgo).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    $this->ana = MiembroEquipo::factory()->create(['proyecto_id' => $this->proyecto->id]);
    $this->actingAs($this->gerente);
});

it('valida el riesgo con mensajes en español junto a cada campo', function (array $datos, string $campo, string $mensaje) {
    $this->from(route('planificacion.riesgos.create', $this->proyecto))
        ->post(route('planificacion.riesgos.store', $this->proyecto), Planificacion::formularioDeRiesgo($this->ana->id, $datos))
        ->assertRedirect(route('planificacion.riesgos.create', $this->proyecto))
        ->assertSessionHasErrors([$campo => $mensaje]);

    expect(Riesgo::query()->count())->toBe(0);
})->with([
    'sin descripción' => [['descripcion' => ''], 'descripcion', 'El campo descripción es obligatorio.'],
    'descripción larga' => [['descripcion' => str_repeat('a', 1001)], 'descripcion', 'El campo descripción no debe tener más de 1000 caracteres.'],
    'sin tipo' => [['tipo' => ''], 'tipo', 'El campo tipo de riesgo es obligatorio.'],
    'probabilidad 0' => [['probabilidad' => '0'], 'probabilidad', 'El valor elegido en probabilidad no es válido.'],
    'impacto 6' => [['impacto' => '6'], 'impacto', 'El valor elegido en impacto no es válido.'],
    'estrategia desconocida' => [['estrategia' => 'ignorar'], 'estrategia', 'El valor elegido en estrategia de respuesta no es válido.'],
    'sin plan de respuesta' => [['plan_respuesta' => ''], 'plan_respuesta', 'El campo plan de respuesta es obligatorio.'],
    'sin responsable' => [['responsable_miembro_id' => ''], 'responsable_miembro_id', 'El campo responsable es obligatorio.'],
    'demasiados disparadores' => [['disparadores' => implode("\n", range(1, 11))], 'disparadores', 'Escribe como mucho 10 disparadores, uno por línea.'],
]);

it('guarda los enteros y un disparador por línea', function () {
    $this->post(route('planificacion.riesgos.store', $this->proyecto), Planificacion::formularioDeRiesgo($this->ana->id))
        ->assertRedirect(route('planificacion.riesgos.index', $this->proyecto));

    $riesgo = Riesgo::query()->first();

    expect($riesgo->probabilidad)->toBe(4)
        ->and($riesgo->impacto)->toBe(5)
        ->and($riesgo->severidad)->toBe(20)
        ->and($riesgo->disparadores)->toBe(['Menos del 50 % confirma su asistencia.', 'Se cancelan dos sesiones seguidas.']);
});
