<?php

use App\Models\Actividad;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 3: validación de la actividad (FR-011, FR-012; data-model.md → Actividad).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    $this->actingAs($this->gerente);
});

it('valida la actividad con mensajes en español junto a cada campo', function (array $datos, string $campo, string $mensaje) {
    $this->from(route('planificacion.cronograma.create', $this->proyecto))
        ->post(route('planificacion.cronograma.store', $this->proyecto), Planificacion::formularioDeActividad($datos))
        ->assertRedirect(route('planificacion.cronograma.create', $this->proyecto))
        ->assertSessionHasErrors([$campo => $mensaje]);

    expect(Actividad::query()->count())->toBe(0);
})->with([
    'sin nombre' => [['nombre' => ''], 'nombre', 'El campo nombre es obligatorio.'],
    'sin inicio' => [['inicio_planificado' => ''], 'inicio_planificado', 'El campo inicio planificado es obligatorio.'],
    'fin antes del inicio' => [['fin_planificado' => '2027-02-28'], 'fin_planificado', 'El campo fin planificado debe ser una fecha igual o posterior a inicio planificado.'],
    'hito de varios días' => [['es_hito' => 'si', 'valor_planificado' => '0'], 'fin_planificado', 'Un hito dura cero días: su fecha de fin es la de inicio.'],
    'hito con valor' => [['es_hito' => 'si', 'fin_planificado' => '2027-03-01'], 'valor_planificado', 'Un hito no tiene valor planificado: escribe 0.'],
    'valor no válido' => [['valor_planificado' => 'mil'], 'valor_planificado', 'Escribe un importe en dólares con coma decimal, por ejemplo 25,50.'],
    'sin hito sí o no' => [['es_hito' => ''], 'es_hito', 'El campo es un hito es obligatorio.'],
    'orden no numérico' => [['orden' => 'uno'], 'orden', 'El campo orden debe ser un número entero.'],
    'tipo de dependencia' => [['dependencias' => [['actividad_id' => 'x', 'tipo' => 'zz', 'desfase_dias' => '0']]], 'dependencias', 'Predecesora 1: elige un tipo de dependencia válido.'],
    'desfase fuera de rango' => [['dependencias' => [['actividad_id' => '', 'tipo' => 'fs', 'desfase_dias' => ''], ['actividad_id' => 'x', 'tipo' => 'fs', 'desfase_dias' => '400']]], 'dependencias', 'Predecesora 2: el desfase debe ser un número entero de días entre -365 y 365.'],
    'desfase decimal' => [['dependencias' => [['actividad_id' => 'x', 'tipo' => 'fs', 'desfase_dias' => '1.5']]], 'dependencias', 'Predecesora 1: el desfase debe ser un número entero de días entre -365 y 365.'],
]);

it('guarda un hito con valor cero e ignora las filas de dependencia vacías', function () {
    $this->post(route('planificacion.cronograma.store', $this->proyecto), Planificacion::formularioDeActividad([
        'es_hito' => 'si', 'fin_planificado' => '2027-03-01', 'valor_planificado' => '0',
        'dependencias' => [['actividad_id' => '', 'tipo' => 'fs', 'desfase_dias' => '']],
    ]))->assertRedirect(route('planificacion.cronograma.index', $this->proyecto));

    $hito = Actividad::query()->first();

    expect($hito->es_hito)->toBeTrue()
        ->and($hito->valor_planificado_centavos)->toBe(0)
        ->and($hito->dependencias)->toBe([]);
});
