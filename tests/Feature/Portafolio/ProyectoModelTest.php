<?php

use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Tests\Feature\Portafolio\Soporte\Mongo;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003: modelo Proyecto (data-model.md → proyectos; research D-07, D-09, D-10).

it('se guarda en la colección proyectos con el código normalizado', function () {
    $proyecto = Proyecto::factory()->create(['codigo' => '  pry-010 ']);

    expect($proyecto->getTable())->toBe('proyectos')
        ->and($proyecto->codigo)->toBe('PRY-010')
        ->and(Mongo::documento('proyectos', $proyecto->getKey())['codigo'])->toBe('PRY-010');
});

it('convierte fase y estado en enums y las fechas en inmutables', function () {
    $proyecto = Proyecto::factory()->create()->fresh();

    expect($proyecto->fase)->toBe(Fase::Inicio)
        ->and($proyecto->estado)->toBe(EstadoProyecto::EnCurso)
        ->and($proyecto->fase_iniciada_en)->toBeInstanceOf(CarbonImmutable::class)
        ->and($proyecto->cerrado_en)->toBeNull()
        ->and($proyecto->transiciones)->toBe([])
        ->and(Mongo::documento('proyectos', $proyecto->getKey())['fase'])->toBe('inicio');
});

it('guarda el historial de fases como lista de subdocumentos con su aprobación', function () {
    $proyecto = Proyecto::factory()->enFase(Fase::Ejecucion)->create()->fresh();

    $crudo = Mongo::documento('proyectos', $proyecto->getKey());

    expect($proyecto->fase)->toBe(Fase::Ejecucion)
        ->and($crudo['transiciones'])->toHaveCount(2)
        ->and($crudo['transiciones'][0])->toHaveKeys(['id', 'tipo', 'desde', 'hacia', 'aprobacion', 'comentario', 'registrada_por', 'registrada_en', 'entregables_completos'])
        ->and($crudo['transiciones'][0]['tipo'])->toBe('avance')
        ->and($crudo['transiciones'][0]['desde'])->toBe('inicio')
        ->and($crudo['transiciones'][1]['hacia'])->toBe('ejecucion')
        ->and($crudo['transiciones'][0]['aprobacion'])->toHaveKeys(['fecha', 'nombre', 'rol']);
});

it('implementa la regla de acceso de la 002 con su gerente', function () {
    $gerente = User::factory()->gerente()->create();
    $proyecto = Proyecto::factory()->paraGerente($gerente)->create();

    expect($proyecto)->toBeInstanceOf(AsignadoAGerente::class)
        ->and($proyecto->gerenteAsignadoId())->toBe((string) $gerente->getKey())
        ->and($proyecto->gerente_id)->toBeString()
        ->and($proyecto->gerente->is($gerente))->toBeTrue();
});

it('crea proyectos en cualquier fase y estado con los estados de la factory', function () {
    $enPausa = Proyecto::factory()->enFase(Fase::SeguimientoControl)->enPausa()->create();
    $cerrado = Proyecto::factory()->cerrado()->create();

    expect($enPausa->fase)->toBe(Fase::SeguimientoControl)
        ->and($enPausa->estado)->toBe(EstadoProyecto::EnPausa)
        ->and($enPausa->transiciones)->toHaveCount(3)
        ->and($cerrado->fase)->toBe(Fase::Cierre)
        ->and($cerrado->estado)->toBe(EstadoProyecto::Cerrado)
        ->and($cerrado->cerrado_en)->not->toBeNull()
        ->and(collect($cerrado->transiciones)->last()['tipo'])->toBe('cierre');
});

it('no deja asignar en bloque la fase, su inicio, el historial ni el cierre', function () {
    $proyecto = Proyecto::factory()->create();
    $antes = $proyecto->only(['fase', 'fase_iniciada_en', 'transiciones', 'cerrado_en']);

    $proyecto->update(['nombre' => 'Nuevo', 'fase' => 'cierre', 'fase_iniciada_en' => now()->addYear(), 'transiciones' => [['tipo' => 'avance']], 'cerrado_en' => now()]);

    expect($proyecto->fresh()->only(['fase', 'fase_iniciada_en', 'transiciones', 'cerrado_en']))->toEqual($antes)
        ->and($proyecto->fresh()->nombre)->toBe('Nuevo');
});
