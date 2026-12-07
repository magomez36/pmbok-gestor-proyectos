<?php

use App\Models\Enums\Fase;
use App\Models\Interesado;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Inicio\ActaConstitucionService;
use App\Services\Inicio\InteresadosService;
use App\Services\Portafolio\Fases\AprobacionFase;
use App\Services\Portafolio\Fases\MotorFases;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Inicio\Soporte\Inicio;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 004, historia 6: Inicio está completa con el acta aprobada y al menos un interesado (FR-017, FR-018,
// SC-002; prompt.md R-3.3). Integración con el motor de fases y el indicador del ciclo de vida de la 003.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create(['name' => 'Ana Torres']);
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create(['codigo' => 'PRY-100']);
    $this->actingAs($this->gerente);
    $this->motor = app(MotorFases::class);
    $this->actas = app(ActaConstitucionService::class);
    $this->interesados = app(InteresadosService::class);
});

function nombresFaltantes(MotorFases $motor, Proyecto $proyecto): array
{
    return array_map(fn ($e) => $e->definicion->clave, $motor->estado($proyecto->fresh())->faltantes);
}

function registrarInteresado(InteresadosService $servicio, Proyecto $proyecto): Interesado
{
    return $servicio->crear($proyecto, [
        'nombre' => 'Rosa Vega', 'cargo' => 'Vicerrectora académica', 'organizacion' => 'Universidad', 'correo' => null,
        'es_interno' => true, 'poder' => 5, 'interes' => 5, 'estrategia' => 'Comité mensual.', 'es_patrocinador' => true,
    ]);
}

it('sin acta aprobada ni interesados no deja avanzar y dice qué falta', function () {
    expect($this->motor->estado($this->proyecto)->puedeAvanzar)->toBeFalse()
        ->and(nombresFaltantes($this->motor, $this->proyecto))->toBe([Inicio::CLAVE_ACTA, Inicio::CLAVE_INTERESADOS]);

    $this->get(route('inicio.acta.show', $this->proyecto))
        ->assertSee('Faltan 2 entregables obligatorios: Acta de constitución aprobada por el sponsor y Registro de interesados con su poder e interés');
});

it('con el acta aprobada falta solo el registro; con un interesado, Inicio está completa y se puede avanzar', function () {
    $acta = $this->actas->crear($this->proyecto, Inicio::datosDeActa());
    $this->actas->aprobar($acta, '2026-11-30', 'Comité.');

    expect(nombresFaltantes($this->motor, $this->proyecto))->toBe([Inicio::CLAVE_INTERESADOS]);

    registrarInteresado($this->interesados, $this->proyecto);

    expect($this->motor->estado($this->proyecto->fresh())->puedeAvanzar)->toBeTrue()
        ->and(nombresFaltantes($this->motor, $this->proyecto))->toBe([]);

    // El indicador del ciclo de vida, en las pantallas de la 004 y en el detalle, dice que Inicio está completa.
    foreach ([route('inicio.acta.show', $this->proyecto), route('inicio.interesados.index', $this->proyecto), route('proyectos.show', $this->proyecto)] as $url) {
        $this->get($url)->assertOk()->assertSee('Lista para pasar a Planificación');
    }
    $this->get(route('proyectos.show', $this->proyecto))->assertSee('Pasar a Planificación');
});

it('tras pasar a Planificación, el indicador marca Inicio como completada', function () {
    $acta = $this->actas->crear($this->proyecto, Inicio::datosDeActa());
    $this->actas->aprobar($acta, '2026-11-30', 'Comité.');
    registrarInteresado($this->interesados, $this->proyecto);

    $this->motor->avanzar($this->proyecto->fresh(), Fase::Inicio, new AprobacionFase(CarbonImmutable::parse('2026-12-01'), 'Rosa Vega', 'Vicerrectora académica', 'Inicio aprobado.'));

    $pasos = $this->motor->pasosDelIndicador($this->proyecto->fresh());
    expect($pasos[0]['estado'])->toBe('completado')->and($pasos[1]['estado'])->toBe('actual');

    $this->get(route('inicio.interesados.index', $this->proyecto))
        ->assertOk()
        ->assertSee('Inicio <span class="sr-only">(completada)</span>', false);
});

it('retirar la aprobación o borrar el último interesado vuelve a impedir el paso', function () {
    $acta = $this->actas->crear($this->proyecto, Inicio::datosDeActa());
    $this->actas->aprobar($acta, '2026-11-30', 'Comité.');
    $interesado = registrarInteresado($this->interesados, $this->proyecto);

    $this->actas->retirarAprobacion($acta->fresh());
    expect(nombresFaltantes($this->motor, $this->proyecto))->toBe([Inicio::CLAVE_ACTA]);

    $this->actas->aprobar($acta->fresh(), '2026-12-01', 'Comité, segunda versión.');
    $this->interesados->eliminar($interesado);
    expect(nombresFaltantes($this->motor, $this->proyecto))->toBe([Inicio::CLAVE_INTERESADOS])
        ->and($this->motor->estado($this->proyecto->fresh())->puedeAvanzar)->toBeFalse();
});

it('las pantallas del acta y de los interesados se enlazan entre sí', function () {
    $this->get(route('inicio.acta.show', $this->proyecto))
        ->assertSee('aria-label="Fase de Inicio"', false)
        ->assertSee('href="'.route('inicio.interesados.index', $this->proyecto).'"', false);
    $this->get(route('inicio.interesados.index', $this->proyecto))
        ->assertSee('href="'.route('inicio.acta.show', $this->proyecto).'"', false);
});
