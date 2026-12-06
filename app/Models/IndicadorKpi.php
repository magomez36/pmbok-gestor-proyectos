<?php

namespace App\Models;

use App\Models\Enums\PerspectivaCmi;
use App\Models\Enums\SentidoIndicador;
use App\Models\Enums\UnidadIndicador;
use Carbon\CarbonImmutable;
use Database\Factories\IndicadorKpiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Indicador del cuadro de mando con su meta y sus umbrales (spec 003, data-model.md →
 * indicadores_kpi). La spec 010 hace configurables meta y umbrales.
 *
 * @property string $id
 * @property string $clave
 * @property string $nombre
 * @property string $descripcion
 * @property PerspectivaCmi $perspectiva
 * @property UnidadIndicador $unidad
 * @property SentidoIndicador $sentido
 * @property float $meta
 * @property float $umbral_verde
 * @property float $umbral_amarillo
 * @property bool $activo
 * @property int $orden
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class IndicadorKpi extends Model
{
    /** @use HasFactory<IndicadorKpiFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'indicadores_kpi';

    /** @var list<string> */
    protected $fillable = ['clave', 'nombre', 'descripcion', 'perspectiva', 'unidad', 'sentido', 'meta', 'umbral_verde', 'umbral_amarillo', 'activo', 'orden'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'perspectiva' => PerspectivaCmi::class,
            'unidad' => UnidadIndicador::class,
            'sentido' => SentidoIndicador::class,
            'meta' => 'float',
            'umbral_verde' => 'float',
            'umbral_amarillo' => 'float',
            'activo' => 'boolean',
            'orden' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
