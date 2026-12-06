<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Models\Enums\EstadoIncidente;
use App\Models\Enums\PrioridadIncidente;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\IncidenteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Incidente del proyecto.
 *
 * Contrato del dominio de la spec 003 (data-model.md → incidentes; research D-15) para la spec 007.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $codigo
 * @property string $titulo
 * @property string $descripcion
 * @property PrioridadIncidente $prioridad
 * @property EstadoIncidente $estado
 * @property string|null $responsable_miembro_id
 * @property string|null $tarea_id
 * @property bool $reportado_por_cliente
 * @property CarbonImmutable $reportado_en
 * @property CarbonImmutable|null $resuelto_en
 * @property string|null $resolucion
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Incidente extends Model implements AsignadoAGerente
{
    /** @use HasFactory<IncidenteFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'incidentes';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'codigo', 'titulo', 'descripcion', 'prioridad', 'estado', 'responsable_miembro_id', 'tarea_id', 'reportado_por_cliente', 'reportado_en', 'resuelto_en', 'resolucion'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'prioridad' => PrioridadIncidente::class,
            'estado' => EstadoIncidente::class,
            'reportado_por_cliente' => 'boolean',
            'reportado_en' => 'immutable_datetime',
            'resuelto_en' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<MiembroEquipo, $this> */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(MiembroEquipo::class, 'responsable_miembro_id');
    }

    /** @return BelongsTo<Tarea, $this> */
    public function tarea(): BelongsTo
    {
        return $this->belongsTo(Tarea::class, 'tarea_id');
    }
}
