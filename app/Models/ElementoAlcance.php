<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Models\Enums\TipoElementoAlcance;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\ElementoAlcanceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;
use MongoDB\Laravel\Relations\HasMany;

/**
 * Elemento de la EDT/WBS o del backlog. El árbol se forma con la referencia al padre.
 *
 * Contrato del dominio de la spec 003 (data-model.md → elementos_alcance; research D-15) para la spec 006.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property TipoElementoAlcance $tipo
 * @property string $codigo
 * @property string $nombre
 * @property string|null $descripcion
 * @property string|null $padre_id
 * @property int $nivel
 * @property int $orden
 * @property int|null $estimacion_puntos
 * @property list<string> $criterios_aceptacion
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class ElementoAlcance extends Model implements AsignadoAGerente
{
    /** @use HasFactory<ElementoAlcanceFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'elementos_alcance';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'tipo', 'codigo', 'nombre', 'descripcion', 'padre_id', 'nivel', 'orden', 'estimacion_puntos', 'criterios_aceptacion'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoElementoAlcance::class,
            'nivel' => 'integer',
            'orden' => 'integer',
            'estimacion_puntos' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<ElementoAlcance, $this> */
    public function padre(): BelongsTo
    {
        return $this->belongsTo(ElementoAlcance::class, 'padre_id');
    }

    /** @return HasMany<ElementoAlcance, $this> */
    public function hijos(): HasMany
    {
        return $this->hasMany(ElementoAlcance::class, 'padre_id');
    }
}
