<?php

use App\Models\CostoReal;
use App\Models\RegistroHoras;
use App\Models\Tarea;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 007, FR-011 y FR-013: validación de los formularios de horas y de costos reales.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Ejecucion::fijarHora();
    $this->gerente = User::factory()->gerente()->create();
    ['proyecto' => $this->proyecto, 'partes' => $partes] = Ejecucion::proyecto($this->gerente);
    [$this->ana] = $partes['miembros'];
    $this->ana->forceFill(['costo_hora_centavos' => 3000])->save();
    $this->tarea = Tarea::factory()->create(['proyecto_id' => $this->proyecto->id]);
    $this->actingAs($this->gerente);
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('registra horas escritas con coma decimal', function () {
    $this->post(route('ejecucion.horas.store', $this->proyecto), ['tarea_id' => $this->tarea->id, 'miembro_id' => $this->ana->id, 'fecha' => '2027-03-15', 'horas' => '2,5', 'descripcion' => ''])
        ->assertRedirect(route('ejecucion.trabajo.index', $this->proyecto))
        ->assertSessionHas('status', 'Horas registradas: 2,5 h de Ana Ruiz.');

    expect(RegistroHoras::query()->sole()->costo_centavos)->toBe(7500);
});

it('rechaza horas no válidas junto al campo', function (array $cambios, string $campo) {
    $this->from(route('ejecucion.horas.create', $this->proyecto))
        ->post(route('ejecucion.horas.store', $this->proyecto), ['tarea_id' => $this->tarea->id, 'miembro_id' => $this->ana->id, 'fecha' => '2027-03-15', 'horas' => '2', ...$cambios])
        ->assertRedirect(route('ejecucion.horas.create', $this->proyecto))
        ->assertSessionHasErrors($campo);
})->with([
    'cero horas' => [['horas' => '0'], 'horas'],
    '25 horas' => [['horas' => '25'], 'horas'],
    'punto decimal' => [['horas' => '2.5'], 'horas'],
    'sin tarea' => [['tarea_id' => ''], 'tarea_id'],
    'sin miembro' => [['miembro_id' => ''], 'miembro_id'],
    'fecha mal escrita' => [['fecha' => '15/03/2027'], 'fecha'],
    'fecha futura' => [['fecha' => '2027-03-16'], 'fecha'],
    'descripción larga' => [['descripcion' => str_repeat('a', 501)], 'descripcion'],
]);

it('registra un costo real con importe en formato español', function () {
    $this->post(route('ejecucion.costos.store', $this->proyecto), ['fecha' => '2027-03-10', 'concepto' => 'Hospedaje', 'tipo' => 'servicio', 'monto' => '1.500,25', 'tarea_id' => '', 'partida_id' => ''])
        ->assertRedirect(route('ejecucion.trabajo.index', $this->proyecto))
        ->assertSessionHas('status', 'Costo «Hospedaje» registrado.');

    expect(CostoReal::query()->sole()->monto_centavos)->toBe(150_025);
});

it('rechaza costos no válidos junto al campo', function (array $cambios, string $campo) {
    $this->from(route('ejecucion.costos.create', $this->proyecto))
        ->post(route('ejecucion.costos.store', $this->proyecto), ['fecha' => '2027-03-10', 'concepto' => 'Hospedaje', 'tipo' => 'servicio', 'monto' => '10,00', ...$cambios])
        ->assertRedirect(route('ejecucion.costos.create', $this->proyecto))
        ->assertSessionHasErrors($campo);
})->with([
    'importe cero' => [['monto' => '0,00'], 'monto'],
    'importe negativo' => [['monto' => '-5'], 'monto'],
    'sin concepto' => [['concepto' => ''], 'concepto'],
    'tipo desconocido' => [['tipo' => 'otro-tipo'], 'tipo'],
    'importe enorme' => [['monto' => '1.000.000.000,01'], 'monto'],
]);

it('marca a la vez la fecha futura y los demás errores del formulario', function () {
    $this->from(route('ejecucion.horas.create', $this->proyecto))
        ->post(route('ejecucion.horas.store', $this->proyecto), ['tarea_id' => $this->tarea->id, 'miembro_id' => $this->ana->id, 'fecha' => '2027-03-16', 'horas' => '25'])
        ->assertSessionHasErrors(['fecha' => App\Services\Ejecucion\HorasService::MENSAJE_FECHA_FUTURA, 'horas']);

    $this->from(route('ejecucion.costos.create', $this->proyecto))
        ->post(route('ejecucion.costos.store', $this->proyecto), ['fecha' => '2027-03-16', 'concepto' => '', 'tipo' => 'servicio', 'monto' => '1,00'])
        ->assertSessionHasErrors(['fecha' => App\Services\Ejecucion\HorasService::MENSAJE_FECHA_FUTURA, 'concepto']);
});
