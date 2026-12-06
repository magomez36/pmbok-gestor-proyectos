<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Índices de los contratos del dominio para las specs 004 a 011 (spec 003, data-model.md; research D-23).
 * Todos empiezan por proyecto_id: toda consulta de esas specs se hace dentro de un proyecto.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    /** @var array<string, array<string, array{0: array<string, int>, 1?: bool}>> */
    private const INDICES = [
        'actas_constitucion' => ['actas_proyecto_unique' => [['proyecto_id' => 1], true]],
        'interesados' => ['interesados_proyecto' => [['proyecto_id' => 1, 'nombre' => 1]]],
        'planes_proyecto' => ['planes_proyecto_unique' => [['proyecto_id' => 1], true]],
        'miembros_equipo' => ['miembros_proyecto' => [['proyecto_id' => 1, 'nombre' => 1]]],
        'elementos_alcance' => ['elementos_proyecto' => [['proyecto_id' => 1, 'padre_id' => 1, 'orden' => 1]]],
        'actividades' => [
            'actividades_proyecto' => [['proyecto_id' => 1, 'inicio_planificado' => 1]],
            'actividades_hitos' => [['proyecto_id' => 1, 'es_hito' => 1, 'fin_planificado' => 1]],
        ],
        'partidas_presupuesto' => ['partidas_proyecto' => [['proyecto_id' => 1, 'categoria' => 1]]],
        'asignaciones_raci' => ['raci_unique' => [['proyecto_id' => 1, 'elemento_alcance_id' => 1, 'miembro_id' => 1], true]],
        'riesgos' => [
            'riesgos_codigo_unique' => [['proyecto_id' => 1, 'codigo' => 1], true],
            'riesgos_estado' => [['proyecto_id' => 1, 'estado' => 1, 'severidad' => -1]],
        ],
        'comunicaciones' => ['comunicaciones_proyecto' => [['proyecto_id' => 1]]],
        'lineas_base' => [
            'lineas_base_version_unique' => [['proyecto_id' => 1, 'tipo' => 1, 'version' => 1], true],
            'lineas_base_vigente' => [['proyecto_id' => 1, 'tipo' => 1, 'vigente' => 1]],
        ],
        'tareas' => [
            'tareas_tablero' => [['proyecto_id' => 1, 'estado' => 1, 'orden' => 1]],
            'tareas_actividad' => [['proyecto_id' => 1, 'actividad_id' => 1]],
        ],
        'registros_horas' => [
            'horas_fecha' => [['proyecto_id' => 1, 'fecha' => 1]],
            'horas_tarea' => [['proyecto_id' => 1, 'tarea_id' => 1]],
        ],
        'costos_reales' => ['costos_fecha' => [['proyecto_id' => 1, 'fecha' => 1]]],
        'incidentes' => [
            'incidentes_codigo_unique' => [['proyecto_id' => 1, 'codigo' => 1], true],
            'incidentes_estado' => [['proyecto_id' => 1, 'estado' => 1, 'prioridad' => 1]],
        ],
        'entregables_producto' => ['entregables_producto_estado' => [['proyecto_id' => 1, 'estado' => 1]]],
        'solicitudes_cambio' => [
            'solicitudes_codigo_unique' => [['proyecto_id' => 1, 'codigo' => 1], true],
            'solicitudes_estado' => [['proyecto_id' => 1, 'estado' => 1]],
        ],
        'lecciones_aprendidas' => ['lecciones_proyecto' => [['proyecto_id' => 1, 'fase' => 1]]],
        'informes_cierre' => ['informes_cierre_unique' => [['proyecto_id' => 1], true]],
    ];

    public function up(): void
    {
        foreach (self::INDICES as $coleccion => $indices) {
            Schema::connection('mongodb')->table($coleccion, function (Blueprint $tabla) use ($indices) {
                foreach ($indices as $nombre => $definicion) {
                    ($definicion[1] ?? false)
                        ? $tabla->unique($definicion[0], $nombre)
                        : $tabla->index($definicion[0], $nombre);
                }
            });
        }

        // Búsqueda de lecciones aprendidas entre proyectos (spec 009).
        Schema::connection('mongodb')->table('lecciones_aprendidas', function (Blueprint $tabla) {
            $tabla->index(
                ['titulo' => 'text', 'descripcion' => 'text', 'recomendacion' => 'text'],
                'lecciones_texto',
                null,
                ['default_language' => 'spanish'],
            );
        });
    }

    public function down(): void
    {
        foreach ([...self::INDICES, 'lecciones_aprendidas' => [...self::INDICES['lecciones_aprendidas'], 'lecciones_texto' => []]] as $coleccion => $indices) {
            Schema::connection('mongodb')->table($coleccion, function (Blueprint $tabla) use ($indices) {
                foreach (array_keys($indices) as $nombre) {
                    $tabla->dropIndexIfExists($nombre);
                }
            });
        }
    }
};
