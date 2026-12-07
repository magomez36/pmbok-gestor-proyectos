<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Models\Enums\EstadoEntregableProducto;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\EntregableProductoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Entregable que se presenta al cliente. Embebe el historial de presentaciones.
 *
 * Contrato del dominio de la spec 003 (data-model.md → entregables_producto; research D-15) para la spec 007.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string|null $elemento_alcance_id
 * @property string $nombre
 * @property string|null $descripcion
 * @property EstadoEntregableProducto $estado
 * @property list<array{presentado_en: string, resultado: string|null, decidido_en: string|null, decidido_por: string|null, motivo: string|null}> $presentaciones
 * @property CarbonImmutable|null $aceptado_en
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class EntregableProducto extends Model implements AsignadoAGerente
{
    /** @use HasFactory<EntregableProductoFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'entregables_producto';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'elemento_alcance_id', 'nombre', 'descripcion', 'estado', 'presentaciones', 'aceptado_en'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => EstadoEntregableProducto::class,
            'aceptado_en' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<ElementoAlcance, $this> */
    public function elementoAlcance(): BelongsTo
    {
        return $this->belongsTo(ElementoAlcance::class, 'elemento_alcance_id');
    }
}
