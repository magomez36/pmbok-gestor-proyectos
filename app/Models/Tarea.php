<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Models\Enums\EstadoTarea;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\TareaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Tarea del tablero de ejecución.
 *
 * Contrato del dominio de la spec 003 (data-model.md → tareas; research D-15) para la spec 007.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string|null $actividad_id
 * @property string|null $elemento_alcance_id
 * @property string|null $responsable_miembro_id
 * @property string $titulo
 * @property string|null $descripcion
 * @property EstadoTarea $estado
 * @property int $porcentaje_avance
 * @property int $orden
 * @property CarbonImmutable|null $inicio_planificado
 * @property CarbonImmutable|null $fin_planificado
 * @property CarbonImmutable|null $inicio_real
 * @property CarbonImmutable|null $fin_real
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Tarea extends Model implements AsignadoAGerente
{
    /** @use HasFactory<TareaFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'tareas';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'actividad_id', 'elemento_alcance_id', 'responsable_miembro_id', 'titulo', 'descripcion', 'estado', 'porcentaje_avance', 'orden', 'inicio_planificado', 'fin_planificado', 'inicio_real', 'fin_real'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => EstadoTarea::class,
            'porcentaje_avance' => 'integer',
            'orden' => 'integer',
            'inicio_planificado' => 'immutable_date',
            'fin_planificado' => 'immutable_date',
            'inicio_real' => 'immutable_date',
            'fin_real' => 'immutable_date',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Actividad, $this> */
    public function actividad(): BelongsTo
    {
        return $this->belongsTo(Actividad::class, 'actividad_id');
    }

    /** @return BelongsTo<ElementoAlcance, $this> */
    public function elementoAlcance(): BelongsTo
    {
        return $this->belongsTo(ElementoAlcance::class, 'elemento_alcance_id');
    }

    /** @return BelongsTo<MiembroEquipo, $this> */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(MiembroEquipo::class, 'responsable_miembro_id');
    }
}
