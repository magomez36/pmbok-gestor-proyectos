<?php

use App\Models\Enums\OrigenMedicion;
use App\Models\MedicionKpi;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Control\ReglasControl;
use App\Support\Fechas;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 010, historia 1: el gerente registra la satisfacción del sponsor (FR-004, FR-011; research D-09).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
    $this->hoy = Fechas::ahora()->toDateString();
    $this->enviar = fn (array $datos = []) => $this->actingAs($this->gerente)->from(route('cmi.satisfaccion.create', $this->proyecto))
        ->post(route('cmi.satisfaccion.store', $this->proyecto), ['valor' => '4', 'fecha' => $this->hoy, 'nota' => '', ...$datos]);
    $this->mediciones = fn () => MedicionKpi::query()->where('proyecto_id', $this->proyecto->id)->where('indicador', 'satisfaccion_sponsor')->orderBy('fecha_corte')->get();
});

it('guarda la medición, la muestra en el cuadro y la anota en la bitácora', function () {
    $this->actingAs($this->gerente)->get(route('cmi.satisfaccion.create', $this->proyecto))->assertOk()->assertSee('Satisfacción del sponsor');
    ($this->enviar)(['nota' => 'Reunión mensual.'])->assertRedirect(route('cmi.proyecto', $this->proyecto));

    $medicion = ($this->mediciones)()->sole();
    expect($medicion->valor)->toBe(4.0)
        ->and($medicion->fecha_corte->toDateString())->toBe($this->hoy)
        ->and($medicion->origen)->toBe(OrigenMedicion::Manual)
        ->and($medicion->nota)->toBe('Reunión mensual.')
        ->and($medicion->registrada_por['nombre'])->toBe($this->gerente->name);
    expect(RegistroAuditoria::query()->where('accion', 'cmi.satisfaccion.registrada')->sole()->proyecto_id)->toBe($this->proyecto->id);
    $this->get(route('cmi.proyecto', $this->proyecto))->assertSee('4 de 5');
});

it('sustituye la de la misma fecha y usa la más reciente', function () {
    ($this->enviar)(['valor' => '2']);
    ($this->enviar)(['valor' => '5']);
    ($this->enviar)(['valor' => '1', 'fecha' => '2026-01-15']);

    expect(($this->mediciones)()->pluck('valor')->all())->toBe([1.0, 5.0]);
    $this->get(route('cmi.proyecto', $this->proyecto))->assertSee('5 de 5');
});

it('rechaza los datos que no valen', function (array $datos, string $campo) {
    ($this->enviar)($datos)->assertSessionHasErrors($campo);

    expect(($this->mediciones)())->toBeEmpty();
})->with([
    'sin valor' => [['valor' => ''], 'valor'],
    'cero' => [['valor' => '0'], 'valor'],
    'seis' => [['valor' => '6'], 'valor'],
    'decimal' => [['valor' => '3.5'], 'valor'],
    'sin fecha' => [['fecha' => ''], 'fecha'],
    'fecha futura' => [['fecha' => '2999-01-01'], 'fecha'],
    'nota larga' => [['nota' => str_repeat('a', 501)], 'nota'],
]);

it('no la admite en un proyecto cerrado', function () {
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->cerrado()->create();

    $this->actingAs($this->gerente)->get(route('cmi.satisfaccion.create', $this->proyecto))->assertRedirect(route('cmi.proyecto', $this->proyecto))
        ->assertSessionHasErrors(['proyecto' => ReglasControl::MENSAJE_CERRADO]);
    ($this->enviar)()->assertSessionHasErrors('proyecto');
    $this->get(route('cmi.proyecto', $this->proyecto))->assertDontSee(route('cmi.satisfaccion.create', $this->proyecto));
    expect(($this->mediciones)())->toBeEmpty();
});

it('solo la ofrece al gerente del proyecto', function () {
    $this->actingAs($this->gerente)->get(route('cmi.proyecto', $this->proyecto))->assertSee(route('cmi.satisfaccion.create', $this->proyecto));
    $this->actingAs(User::factory()->superadmin()->create())->get(route('cmi.proyecto', $this->proyecto))->assertDontSee(route('cmi.satisfaccion.create', $this->proyecto));
});
