<?php

use App\Models\DefinicionEntregable;
use App\Models\EntregableProyecto;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Services\Portafolio\Fases\EntregableEnFase;
use App\Services\Portafolio\Fases\MotorFases;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Portafolio\Soporte\Fases;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 3: estado de la fase actual, qué falta y qué se puede hacer (FR-012, FR-013,
// FR-016, FR-023; contracts/motor-fases.md → "EstadoFase"; research D-20).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->motor = app(MotorFases::class);
});

it('lista los entregables activos de la fase actual en orden y los obligatorios pendientes', function () {
    $proyecto = Proyecto::factory()->create();
    DefinicionEntregable::factory()->inactivo()->create(['nombre' => 'Inactivo', 'orden' => 1]);
    DefinicionEntregable::factory()->opcional()->create(['nombre' => 'Opcional', 'orden' => 5]);
    EntregableProyecto::factory()->for($proyecto)->completado()->create(['clave' => 'inicio.registro_interesados', 'fase' => Fase::Inicio]);

    $estado = $this->motor->estado($proyecto);

    expect($estado->fase)->toBe(Fase::Inicio)
        ->and(array_map(fn (EntregableEnFase $e) => $e->definicion->nombre, $estado->entregables))->toBe(['Opcional', 'Acta de constitución aprobada por el sponsor', 'Registro de interesados con su poder e interés'])
        ->and(array_map(fn (EntregableEnFase $e) => $e->completado, $estado->entregables))->toBe([false, false, true])
        ->and($estado->entregables[2]->registro?->clave)->toBe('inicio.registro_interesados')
        ->and(array_map(fn (EntregableEnFase $e) => $e->definicion->clave, $estado->faltantes))->toBe(['inicio.acta_constitucion'])
        ->and($estado->puedeAvanzar)->toBeFalse()
        ->and($estado->puedeRetroceder)->toBeFalse()
        ->and($estado->resumen)->toBe('Falta 1 entregable obligatorio: Acta de constitución aprobada por el sponsor');
});

it('nombra todos los obligatorios que faltan', function () {
    $estado = $this->motor->estado(Proyecto::factory()->create());

    expect($estado->resumen)->toBe('Faltan 2 entregables obligatorios: Acta de constitución aprobada por el sponsor y Registro de interesados con su poder e interés');
});

it('un entregable reabierto vuelve a faltar', function () {
    $proyecto = Proyecto::factory()->create();
    Fases::completarObligatorios($proyecto);
    EntregableProyecto::query()->where('clave', 'inicio.acta_constitucion')->update(['completado' => false]);

    expect(array_map(fn (EntregableEnFase $e) => $e->definicion->clave, $this->motor->estado($proyecto)->faltantes))->toBe(['inicio.acta_constitucion']);
});

it('está lista para pasar cuando no falta ningún obligatorio, o si la fase no tiene obligatorios', function () {
    $proyecto = Proyecto::factory()->enFase(Fase::Planificacion)->create();
    Fases::completarObligatorios($proyecto);
    $sinObligatorios = Proyecto::factory()->enFase(Fase::Ejecucion)->create();
    DefinicionEntregable::query()->where('fase', 'ejecucion')->update(['obligatorio' => false]);

    foreach ([[$proyecto, 'Lista para pasar a Ejecución'], [$sinObligatorios, 'Lista para pasar a Seguimiento y control']] as [$caso, $resumen]) {
        $estado = $this->motor->estado($caso);
        expect($estado->faltantes)->toBe([])
            ->and($estado->puedeAvanzar)->toBeTrue()
            ->and($estado->puedeRetroceder)->toBeTrue()
            ->and($estado->resumen)->toBe($resumen);
    }
});

it('en Cierre está lista para cerrar el proyecto', function () {
    $proyecto = Proyecto::factory()->enFase(Fase::Cierre)->create();
    Fases::completarObligatorios($proyecto);

    expect($this->motor->estado($proyecto)->resumen)->toBe('Lista para cerrar el proyecto');
});

it('en pausa o cerrado no se puede avanzar ni retroceder', function (string $caso, string $resumen) {
    $proyecto = $caso === 'pausa'
        ? Proyecto::factory()->enFase(Fase::Ejecucion)->enPausa()->create()
        : Proyecto::factory()->cerrado()->create();
    Fases::completarObligatorios($proyecto);

    $estado = $this->motor->estado($proyecto);

    expect($estado->puedeAvanzar)->toBeFalse()
        ->and($estado->puedeRetroceder)->toBeFalse()
        ->and($estado->resumen)->toBe($resumen);
})->with([['pausa', 'Proyecto en pausa'], ['cerrado', 'Proyecto cerrado']]);

it('un obligatorio que se desactiva o pasa a opcional deja de bloquear', function () {
    $proyecto = Proyecto::factory()->create();
    DefinicionEntregable::query()->where('clave', 'inicio.acta_constitucion')->update(['activo' => false]);
    DefinicionEntregable::query()->where('clave', 'inicio.registro_interesados')->update(['obligatorio' => false]);

    expect($this->motor->estado($proyecto)->puedeAvanzar)->toBeTrue();
});
