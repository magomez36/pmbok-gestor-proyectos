<?php

use App\Models\DefinicionEntregable;
use App\Models\EntregableProyecto;
use App\Models\Proyecto;
use MongoDB\Driver\Exception\BulkWriteException;
use Tests\Feature\Portafolio\Soporte\Mongo;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003: índices del portafolio y del motor de fases (data-model.md; research D-23) y migración
// de datos que siembra el catálogo inicial (research D-12).

it('crea los índices de proyectos', function () {
    $indices = Mongo::indices('proyectos');

    expect($indices['proyectos_codigo_unique']['clave'])->toBe(['codigo' => 1])
        ->and($indices['proyectos_codigo_unique']['unico'])->toBeTrue()
        ->and($indices['proyectos_nombre']['clave'])->toBe(['nombre' => 1])
        ->and($indices['proyectos_gerente']['clave'])->toBe(['gerente_id' => 1, 'nombre' => 1])
        ->and($indices['proyectos_fase']['clave'])->toBe(['fase' => 1, 'nombre' => 1])
        ->and($indices['proyectos_estado']['clave'])->toBe(['estado' => 1, 'nombre' => 1])
        ->and($indices['proyectos_recientes']['clave'])->toBe(['fase_iniciada_en' => -1]);
});

it('crea los índices de los entregables, los catálogos y los indicadores', function () {
    $definiciones = Mongo::indices('definiciones_entregables');
    $entregables = Mongo::indices('entregables_proyecto');

    expect($definiciones['definiciones_clave_unique']['clave'])->toBe(['clave' => 1])
        ->and($definiciones['definiciones_clave_unique']['unico'])->toBeTrue()
        ->and($definiciones['definiciones_fase']['clave'])->toBe(['fase' => 1, 'orden' => 1])
        ->and($entregables['entregables_proyecto_clave_unique']['clave'])->toBe(['proyecto_id' => 1, 'clave' => 1])
        ->and($entregables['entregables_proyecto_clave_unique']['unico'])->toBeTrue()
        ->and($entregables['entregables_proyecto_fase']['clave'])->toBe(['proyecto_id' => 1, 'fase' => 1, 'completado' => 1])
        ->and(Mongo::indices('catalogos')['catalogos_tipo_unique']['unico'])->toBeTrue()
        ->and(Mongo::indices('indicadores_kpi')['indicadores_clave_unique']['unico'])->toBeTrue()
        ->and(Mongo::indices('indicadores_kpi')['indicadores_perspectiva']['clave'])->toBe(['perspectiva' => 1, 'orden' => 1])
        ->and(Mongo::indices('mediciones_kpi')['mediciones_unique']['clave'])->toBe(['proyecto_id' => 1, 'indicador' => 1, 'fecha_corte' => 1])
        ->and(Mongo::indices('mediciones_kpi')['mediciones_unique']['unico'])->toBeTrue();
});

it('rechaza un código de proyecto repetido', function () {
    Proyecto::factory()->create(['codigo' => 'PRY-100']);

    Proyecto::factory()->create(['codigo' => 'pry-100']);
})->throws(BulkWriteException::class);

it('rechaza una clave de entregable repetida', function () {
    DefinicionEntregable::factory()->create(['clave' => 'personalizado.uno']);

    DefinicionEntregable::factory()->create(['clave' => 'personalizado.uno']);
})->throws(BulkWriteException::class);

it('rechaza dos estados del mismo entregable en un proyecto', function () {
    $proyecto = Proyecto::factory()->create();

    EntregableProyecto::factory()->create(['proyecto_id' => $proyecto->id, 'clave' => 'inicio.acta_constitucion']);
    EntregableProyecto::factory()->create(['proyecto_id' => $proyecto->id, 'clave' => 'inicio.acta_constitucion']);
})->throws(BulkWriteException::class);

it('siembra el catálogo inicial con la migración de datos, en todos los entornos', function () {
    expect(DefinicionEntregable::query()->count())->toBe(0);

    $migracion = require database_path('migrations/2026_12_06_000003_sembrar_catalogo_inicial.php');
    $migracion->up();

    expect(DefinicionEntregable::query()->count())->toBe(22);
});
