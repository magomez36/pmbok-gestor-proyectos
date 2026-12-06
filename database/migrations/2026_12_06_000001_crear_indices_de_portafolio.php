<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Índices del portafolio, del motor de fases y del catálogo de indicadores (spec 003, data-model.md;
 * research D-23). Las colecciones se crean solas al insertar; aquí solo se crean los índices.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    /** @var array<string, array<string, array{0: array<string, int>, 1?: bool}>> */
    private const INDICES = [
        'proyectos' => [
            'proyectos_codigo_unique' => [['codigo' => 1], true],
            'proyectos_nombre' => [['nombre' => 1]],
            'proyectos_gerente' => [['gerente_id' => 1, 'nombre' => 1]],
            'proyectos_fase' => [['fase' => 1, 'nombre' => 1]],
            'proyectos_estado' => [['estado' => 1, 'nombre' => 1]],
            'proyectos_recientes' => [['fase_iniciada_en' => -1]],
        ],
        'definiciones_entregables' => [
            'definiciones_clave_unique' => [['clave' => 1], true],
            'definiciones_fase' => [['fase' => 1, 'orden' => 1]],
        ],
        'entregables_proyecto' => [
            'entregables_proyecto_clave_unique' => [['proyecto_id' => 1, 'clave' => 1], true],
            'entregables_proyecto_fase' => [['proyecto_id' => 1, 'fase' => 1, 'completado' => 1]],
        ],
        'catalogos' => [
            'catalogos_tipo_unique' => [['tipo' => 1], true],
        ],
        'indicadores_kpi' => [
            'indicadores_clave_unique' => [['clave' => 1], true],
            'indicadores_perspectiva' => [['perspectiva' => 1, 'orden' => 1]],
        ],
        'mediciones_kpi' => [
            'mediciones_unique' => [['proyecto_id' => 1, 'indicador' => 1, 'fecha_corte' => 1], true],
        ],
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
    }

    public function down(): void
    {
        foreach (self::INDICES as $coleccion => $indices) {
            Schema::connection('mongodb')->table($coleccion, function (Blueprint $tabla) use ($indices) {
                foreach (array_keys($indices) as $nombre) {
                    $tabla->dropIndexIfExists($nombre);
                }
            });
        }
    }
};
