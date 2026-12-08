<?php

use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 008, historia 3: historial de versiones de las líneas base (FR-011).

beforeEach(function () {
    $this->seed([UsuariosDePruebaSeeder::class, CatalogoInicialSeeder::class, ProyectosDemostracionSeeder::class]);
    $this->proyecto = Proyecto::query()->where('codigo', 'PRY-004')->firstOrFail();
    $this->actingAs($this->proyecto->gerente);
});

it('lista todas las versiones, señala la vigente y enlaza la solicitud que la originó', function () {
    $html = $this->get(route('control.lineas-base.index', $this->proyecto))->assertOk()->getContent();
    $v2 = LineaBase::query()->where('proyecto_id', $this->proyecto->id)->where('version', 2)->sole();

    expect(substr_count($html, 'Vigente</span>'))->toBe(3)
        ->and($html)->toContain('Cronograma, versión 1')->toContain('Cronograma, versión 2')
        ->and($html)->toContain(route('control.cambios.show', [$this->proyecto, $v2->solicitud_cambio_id]));
});

it('muestra el contenido de cada tipo', function (string $tipo, string $contiene) {
    $linea = LineaBase::query()->where('proyecto_id', $this->proyecto->id)->where('tipo', $tipo)->where('vigente', true)->sole();

    $this->get(route('control.lineas-base.show', [$this->proyecto, $linea->id]))->assertOk()->assertSee($contiene);
})->with([['alcance', 'Migración de datos académicos'], ['cronograma', 'Estabilización y soporte'], ['costo', '$ 200.000,00']]);

it('explica que aún no hay líneas base', function () {
    $sin = Proyecto::query()->where('codigo', 'PRY-001')->firstOrFail();

    $this->actingAs(User::query()->where('email', 'pmo@pmbok.local')->firstOrFail())
        ->get(route('control.lineas-base.index', $sin))->assertOk()->assertSee('Todavía no hay líneas base.');
});
