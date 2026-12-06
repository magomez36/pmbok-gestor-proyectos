<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Models\Enums\Fase;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\EntregableProyectoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Estado de un entregable de fase en un proyecto (spec 003, data-model.md → entregables_proyecto;
 * research D-11). Sin documento, el entregable está pendiente. Solo lo escribe EntregablesDeFase.
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $clave
 * @property Fase $fase
 * @property bool $completado
 * @property CarbonImmutable|null $completado_en
 * @property array{id: string|null, nombre: string}|null $completado_por
 * @property string|null $comentario
 * @property array{tipo: string, id: string, descripcion: string}|null $referencia
 * @property CarbonImmutable|null $reabierto_en
 * @property array{id: string|null, nombre: string}|null $reabierto_por
 * @property string|null $motivo_reapertura
 */
class EntregableProyecto extends Model implements AsignadoAGerente
{
    /** @use HasFactory<EntregableProyectoFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'entregables_proyecto';

    /** @var list<string> */
    protected $fillable = [
        'proyecto_id', 'clave', 'fase', 'completado', 'completado_en', 'completado_por', 'comentario',
        'referencia', 'reabierto_en', 'reabierto_por', 'motivo_reapertura',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fase' => Fase::class,
            'completado' => 'boolean',
            'completado_en' => 'immutable_datetime',
            'reabierto_en' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
