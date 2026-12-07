<?php

use App\Models\ActaConstitucion;
use App\Models\AsignacionRaci;
use App\Models\Incidente;
use App\Models\InformeCierre;
use App\Models\LineaBase;
use App\Models\MedicionKpi;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\Riesgo;
use App\Models\SolicitudCambio;
use MongoDB\Driver\Exception\BulkWriteException;
use Tests\Feature\Portafolio\Soporte\Mongo;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 7: índices de los contratos (data-model.md → "Índices"; research D-23).

it('crea los índices de cada colección de contratos empezando por proyecto_id', function (string $coleccion, string $nombre, array $clave, bool $unico) {
    $indices = Mongo::indices($coleccion);

    expect($indices)->toHaveKey($nombre)
        ->and($indices[$nombre]['clave'])->toBe($clave)
        ->and($indices[$nombre]['unico'])->toBe($unico)
        ->and(array_key_first($clave))->toBe('proyecto_id');
})->with([
    ['actas_constitucion', 'actas_proyecto_unique', ['proyecto_id' => 1], true],
    ['interesados', 'interesados_proyecto', ['proyecto_id' => 1, 'nombre' => 1], false],
    ['planes_proyecto', 'planes_proyecto_unique', ['proyecto_id' => 1], true],
    ['miembros_equipo', 'miembros_proyecto', ['proyecto_id' => 1, 'nombre' => 1], false],
    ['elementos_alcance', 'elementos_proyecto', ['proyecto_id' => 1, 'padre_id' => 1, 'orden' => 1], false],
    ['actividades', 'actividades_proyecto', ['proyecto_id' => 1, 'inicio_planificado' => 1], false],
    ['actividades', 'actividades_hitos', ['proyecto_id' => 1, 'es_hito' => 1, 'fin_planificado' => 1], false],
    ['partidas_presupuesto', 'partidas_proyecto', ['proyecto_id' => 1, 'categoria' => 1], false],
    ['asignaciones_raci', 'raci_unique', ['proyecto_id' => 1, 'elemento_alcance_id' => 1, 'miembro_id' => 1], true],
    ['riesgos', 'riesgos_codigo_unique', ['proyecto_id' => 1, 'codigo' => 1], true],
    ['riesgos', 'riesgos_estado', ['proyecto_id' => 1, 'estado' => 1, 'severidad' => -1], false],
    ['comunicaciones', 'comunicaciones_proyecto', ['proyecto_id' => 1], false],
    ['lineas_base', 'lineas_base_version_unique', ['proyecto_id' => 1, 'tipo' => 1, 'version' => 1], true],
    ['lineas_base', 'lineas_base_vigente', ['proyecto_id' => 1, 'tipo' => 1, 'vigente' => 1], false],
    ['tareas', 'tareas_tablero', ['proyecto_id' => 1, 'estado' => 1, 'orden' => 1], false],
    ['tareas', 'tareas_actividad', ['proyecto_id' => 1, 'actividad_id' => 1], false],
    ['registros_horas', 'horas_fecha', ['proyecto_id' => 1, 'fecha' => 1], false],
    ['registros_horas', 'horas_tarea', ['proyecto_id' => 1, 'tarea_id' => 1], false],
    ['costos_reales', 'costos_fecha', ['proyecto_id' => 1, 'fecha' => 1], false],
    ['incidentes', 'incidentes_codigo_unique', ['proyecto_id' => 1, 'codigo' => 1], true],
    ['incidentes', 'incidentes_estado', ['proyecto_id' => 1, 'estado' => 1, 'prioridad' => 1], false],
    ['entregables_producto', 'entregables_producto_estado', ['proyecto_id' => 1, 'estado' => 1], false],
    ['solicitudes_cambio', 'solicitudes_codigo_unique', ['proyecto_id' => 1, 'codigo' => 1], true],
    ['solicitudes_cambio', 'solicitudes_estado', ['proyecto_id' => 1, 'estado' => 1], false],
    ['lecciones_aprendidas', 'lecciones_proyecto', ['proyecto_id' => 1, 'fase' => 1], false],
    ['informes_cierre', 'informes_cierre_unique', ['proyecto_id' => 1], true],
]);

it('crea el índice de texto en español de las lecciones aprendidas', function () {
    $indice = Mongo::indices('lecciones_aprendidas')['lecciones_texto'];

    expect($indice['info']['default_language'] ?? null)->toBe('spanish')
        ->and(array_keys($indice['info']['weights'] ?? []))->toEqualCanonicalizing(['titulo', 'descripcion', 'recomendacion']);
});

it('impide un segundo documento 1:1 o un código repetido en el mismo proyecto', function (Closure $duplicar) {
    $duplicar(Proyecto::factory()->create());
})->with([
    'acta' => [fn (Proyecto $p) => ActaConstitucion::factory()->count(2)->for($p)->create()],
    'plan' => [fn (Proyecto $p) => PlanProyecto::factory()->count(2)->for($p)->create()],
    'informe de cierre' => [fn (Proyecto $p) => InformeCierre::factory()->count(2)->for($p)->create()],
    'código de riesgo' => [fn (Proyecto $p) => Riesgo::factory()->count(2)->for($p)->create(['codigo' => 'R-01'])],
    'código de incidente' => [fn (Proyecto $p) => Incidente::factory()->count(2)->for($p)->create(['codigo' => 'INC-01'])],
    'código de solicitud' => [fn (Proyecto $p) => SolicitudCambio::factory()->count(2)->for($p)->create(['codigo' => 'SC-01'])],
    'versión de línea base' => [fn (Proyecto $p) => LineaBase::factory()->count(2)->for($p)->costo()->create(['version' => 1])],
    'celda RACI' => [function (Proyecto $p) {
        $raci = AsignacionRaci::factory()->for($p)->create();
        AsignacionRaci::factory()->for($p)->create(['elemento_alcance_id' => $raci->elemento_alcance_id, 'miembro_id' => $raci->miembro_id]);
    }],
    'medición' => [fn (Proyecto $p) => MedicionKpi::factory()->count(2)->for($p)->create(['indicador' => 'cpi', 'fecha_corte' => '2026-12-01'])],
])->throws(BulkWriteException::class);

it('permite el mismo código de riesgo en proyectos distintos', function () {
    Riesgo::factory()->for(Proyecto::factory())->create(['codigo' => 'R-01']);
    Riesgo::factory()->for(Proyecto::factory())->create(['codigo' => 'R-01']);

    expect(Riesgo::query()->count())->toBe(2);
});
