<?php

use App\Models\Enums\EstadoRiesgo;
use App\Models\RegistroAuditoria;
use App\Models\Riesgo;
use App\Support\Fechas;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Control\Soporte\Escenario;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 008, historia 4: seguimiento de riesgos (FR-012, FR-013, FR-015; research D-07).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->e = new Escenario;
    $this->actingAs($this->e->gerente);
    $this->riesgo = fn (string $codigo, array $mas = []) => Riesgo::factory()->create(['proyecto_id' => $this->e->proyecto->id, 'codigo' => $codigo, 'severidad' => 6, ...$mas]);
    $this->seguir = fn (Riesgo $riesgo, string $estado = 'en_seguimiento', string $nota = 'Sin cambios.') => $this->post(route('control.riesgos.seguimiento.store', [$this->e->proyecto, $riesgo->id]), compact('estado', 'nota'));
    $this->hace = fn (int $dias) => ['seguimientos' => [['fecha' => Fechas::ahora()->subDays($dias)->toDateString(), 'estado' => 'en_seguimiento', 'nota' => 'Revisado.', 'registrado_por' => ['id' => null, 'nombre' => 'Ana']]]];
});

it('cambia el estado y conserva los seguimientos anteriores', function () {
    $riesgo = ($this->riesgo)('R-01', ($this->hace)(40));

    $this->get(route('control.riesgos.seguimiento.create', [$this->e->proyecto, $riesgo->id]))->assertOk()->assertSee('Revisado.')->assertSee($riesgo->disparadores[0]);
    ($this->seguir)($riesgo, 'materializado', 'Ocurrió ayer.')->assertRedirect(route('control.riesgos.index', $this->e->proyecto))->assertSessionHas('status');

    $riesgo->refresh();
    expect($riesgo->estado)->toBe(EstadoRiesgo::Materializado)
        ->and(array_column($riesgo->seguimientos, 'nota'))->toBe(['Revisado.', 'Ocurrió ayer.'])
        ->and($riesgo->seguimientos[1])->toBe(['fecha' => Fechas::ahora()->toDateString(), 'estado' => 'materializado', 'nota' => 'Ocurrió ayer.', 'registrado_por' => ['id' => (string) $this->e->gerente->getKey(), 'nombre' => $this->e->gerente->name]])
        ->and(RegistroAuditoria::query()->where('accion', 'control.riesgo.seguimiento')->count())->toBe(1);
});

it('completa el entregable cuando cada riesgo abierto tiene un seguimiento reciente', function () {
    ($this->riesgo)('R-01', ($this->hace)(30));
    ($this->riesgo)('R-02', ['estado' => EstadoRiesgo::Cerrado]);
    $atrasado = ($this->riesgo)('R-03', ($this->hace)(31));
    $sinSeguimiento = ($this->riesgo)('R-04');

    ($this->seguir)($sinSeguimiento);
    expect($this->e->entregable('control.seguimiento_riesgos'))->toBeFalse();
    ($this->seguir)($atrasado);
    expect($this->e->entregable('control.seguimiento_riesgos'))->toBeTrue();
});

it('ordena los abiertos por severidad, deja los cerrados al final y señala los altos', function () {
    ($this->riesgo)('R-01', ['severidad' => 25, 'estado' => EstadoRiesgo::Cerrado]);
    ($this->riesgo)('R-02', ['severidad' => 4]);
    ($this->riesgo)('R-03', ['severidad' => 15]);

    $html = $this->get(route('control.riesgos.index', $this->e->proyecto))->assertOk()->getContent();
    preg_match_all('/R-0\d(?= ·)/', $html, $codigos);
    expect(array_values(array_unique($codigos[0])))->toBe(['R-03', 'R-02', 'R-01'])
        ->and(substr_count($html, 'Alto: 15'))->toBe(1)
        ->and($html)->not->toContain('Alto: 25');
});

it('valida el estado y la nota', function () {
    ($this->seguir)(($this->riesgo)('R-01'), 'otro', '')->assertSessionHasErrors(['estado', 'nota']);
});

it('explica que no hay riesgos registrados', function () {
    $this->get(route('control.riesgos.index', $this->e->proyecto))->assertOk()->assertSee('Todavía no hay riesgos registrados.');
});
