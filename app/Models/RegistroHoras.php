<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\RegistroHorasFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Horas trabajadas por un miembro en una tarea. El costo es una instantánea (horas × tarifa del miembro al registrar).
 *
 * Contrato del dominio de la spec 003 (data-model.md → registros_horas; research D-15) para la spec 007.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $tarea_id
 * @property string $miembro_id
 * @property CarbonImmutable $fecha
 * @property float $horas
 * @property int $costo_centavos
 * @property string|null $descripcion
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class RegistroHoras extends Model implements AsignadoAGerente
{
    /** @use HasFactory<RegistroHorasFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'registros_horas';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'tarea_id', 'miembro_id', 'fecha', 'horas', 'costo_centavos', 'descripcion'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'immutable_date',
            'horas' => 'float',
            'costo_centavos' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Tarea, $this> */
    public function tarea(): BelongsTo
    {
        return $this->belongsTo(Tarea::class, 'tarea_id');
    }

    /** @return BelongsTo<MiembroEquipo, $this> */
    public function miembro(): BelongsTo
    {
        return $this->belongsTo(MiembroEquipo::class, 'miembro_id');
    }
}
