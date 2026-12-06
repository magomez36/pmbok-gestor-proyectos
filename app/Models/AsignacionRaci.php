<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Models\Enums\RolRaci;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\AsignacionRaciFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Celda de la matriz RACI: un miembro con un rol sobre un elemento del alcance.
 *
 * Contrato del dominio de la spec 003 (data-model.md → asignaciones_raci; research D-15) para la spec 006.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $elemento_alcance_id
 * @property string $miembro_id
 * @property RolRaci $rol
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class AsignacionRaci extends Model implements AsignadoAGerente
{
    /** @use HasFactory<AsignacionRaciFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'asignaciones_raci';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'elemento_alcance_id', 'miembro_id', 'rol'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rol' => RolRaci::class,
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<ElementoAlcance, $this> */
    public function elementoAlcance(): BelongsTo
    {
        return $this->belongsTo(ElementoAlcance::class, 'elemento_alcance_id');
    }

    /** @return BelongsTo<MiembroEquipo, $this> */
    public function miembro(): BelongsTo
    {
        return $this->belongsTo(MiembroEquipo::class, 'miembro_id');
    }
}
