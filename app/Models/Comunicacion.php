<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\ComunicacionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Entrada del plan de comunicaciones. La audiencia son referencias a interesados.
 *
 * Contrato del dominio de la spec 003 (data-model.md → comunicaciones; research D-15) para la spec 006.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $informacion
 * @property list<string> $interesado_ids
 * @property string $metodo
 * @property string $frecuencia
 * @property string $formato
 * @property string|null $responsable_miembro_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Comunicacion extends Model implements AsignadoAGerente
{
    /** @use HasFactory<ComunicacionFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'comunicaciones';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'informacion', 'interesado_ids', 'metodo', 'frecuencia', 'formato', 'responsable_miembro_id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<MiembroEquipo, $this> */
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(MiembroEquipo::class, 'responsable_miembro_id');
    }
}
