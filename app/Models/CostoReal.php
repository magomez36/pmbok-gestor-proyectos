<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\CostoRealFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Costo real distinto de las horas (material, licencias…). El tipo es una clave del catálogo tipos_costo.
 *
 * Contrato del dominio de la spec 003 (data-model.md → costos_reales; research D-15) para la spec 007.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property CarbonImmutable $fecha
 * @property string $concepto
 * @property string $tipo
 * @property int $monto_centavos
 * @property string|null $tarea_id
 * @property string|null $partida_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class CostoReal extends Model implements AsignadoAGerente
{
    /** @use HasFactory<CostoRealFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'costos_reales';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'fecha', 'concepto', 'tipo', 'monto_centavos', 'tarea_id', 'partida_id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'immutable_date',
            'monto_centavos' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Tarea, $this> */
    public function tarea(): BelongsTo
    {
        return $this->belongsTo(Tarea::class, 'tarea_id');
    }

    /** @return BelongsTo<PartidaPresupuesto, $this> */
    public function partida(): BelongsTo
    {
        return $this->belongsTo(PartidaPresupuesto::class, 'partida_id');
    }
}
