<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\PartidaPresupuestoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Partida del presupuesto. La categoría es una clave del catálogo categorias_presupuesto.
 *
 * Contrato del dominio de la spec 003 (data-model.md → partidas_presupuesto; research D-15) para la spec 006.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $categoria
 * @property string $descripcion
 * @property int $monto_centavos
 * @property string|null $actividad_id
 * @property bool $es_reserva
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class PartidaPresupuesto extends Model implements AsignadoAGerente
{
    /** @use HasFactory<PartidaPresupuestoFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'partidas_presupuesto';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'categoria', 'descripcion', 'monto_centavos', 'actividad_id', 'es_reserva'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'monto_centavos' => 'integer',
            'es_reserva' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Actividad, $this> */
    public function actividad(): BelongsTo
    {
        return $this->belongsTo(Actividad::class, 'actividad_id');
    }
}
