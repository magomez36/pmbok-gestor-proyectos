<?php

use App\Models\Enums\Fase;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 1: validación del miembro del equipo (FR-005; data-model.md → MiembroEquipo).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    $this->actingAs($this->gerente);
});

it('valida el miembro con mensajes en español junto a cada campo', function (array $datos, string $campo, string $mensaje) {
    $this->from(route('planificacion.equipo.create', $this->proyecto))
        ->post(route('planificacion.equipo.store', $this->proyecto), Planificacion::formularioDeMiembro($datos))
        ->assertRedirect(route('planificacion.equipo.create', $this->proyecto))
        ->assertSessionHasErrors([$campo => $mensaje]);

    expect(MiembroEquipo::query()->count())->toBe(0);
})->with([
    'sin nombre' => [['nombre' => ''], 'nombre', 'El campo nombre es obligatorio.'],
    'nombre largo' => [['nombre' => str_repeat('a', 151)], 'nombre', 'El campo nombre no debe tener más de 150 caracteres.'],
    'sin rol' => [['rol' => ''], 'rol', 'El campo rol es obligatorio.'],
    'correo no válido' => [['correo' => 'ana@'], 'correo', 'El campo correo debe ser una dirección de correo válida.'],
    'dedicación cero' => [['dedicacion_porcentaje' => '0'], 'dedicacion_porcentaje', 'El campo dedicación debe estar entre 1 y 100.'],
    'dedicación 120' => [['dedicacion_porcentaje' => '120'], 'dedicacion_porcentaje', 'El campo dedicación debe estar entre 1 y 100.'],
    'dedicación decimal' => [['dedicacion_porcentaje' => '50.5'], 'dedicacion_porcentaje', 'El campo dedicación debe ser un número entero.'],
    'costo no válido' => [['costo_hora' => '25.5'], 'costo_hora', 'Escribe un importe en dólares con coma decimal, por ejemplo 25,50.'],
    'sin costo' => [['costo_hora' => ''], 'costo_hora', 'El campo costo por hora es obligatorio.'],
    'sin fecha de alta' => [['fecha_alta' => ''], 'fecha_alta', 'El campo fecha de incorporación es obligatorio.'],
    'fecha de alta no válida' => [['fecha_alta' => '2027-02-30'], 'fecha_alta', 'El campo fecha de incorporación debe tener el formato Y-m-d.'],
    'baja antes del alta' => [['fecha_baja' => '2027-02-01'], 'fecha_baja', 'El campo fecha de baja debe ser una fecha igual o posterior a fecha de incorporación.'],
]);

it('guarda los tipos correctos: centavos, enteros, días del calendario y correo vacío como null', function () {
    $this->post(route('planificacion.equipo.store', $this->proyecto), Planificacion::formularioDeMiembro(['correo' => '', 'costo_hora' => '0', 'fecha_baja' => '2027-12-31']))
        ->assertRedirect(route('planificacion.equipo.index', $this->proyecto));

    $miembro = MiembroEquipo::query()->first();

    expect($miembro->correo)->toBeNull()
        ->and($miembro->costo_hora_centavos)->toBe(0)
        ->and($miembro->dedicacion_porcentaje)->toBe(50)
        ->and($miembro->fecha_alta->toIso8601ZuluString())->toBe('2027-03-01T00:00:00Z')
        ->and($miembro->fecha_baja->toDateString())->toBe('2027-12-31');
});
