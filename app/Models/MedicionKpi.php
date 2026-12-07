<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Models\Enums\OrigenMedicion;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\MedicionKpiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Valor de un indicador del cuadro de mando en una fecha de corte. El indicador es la clave de indicadores_kpi.
 *
 * Contrato del dominio de la spec 003 (data-model.md → mediciones_kpi; research D-15) para la spec 005, 008, 010.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $indicador
 * @property CarbonImmutable $fecha_corte
 * @property float $valor
 * @property OrigenMedicion $origen
 * @property array{id: string|null, nombre: string}|null $registrada_por
 * @property string|null $nota
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class MedicionKpi extends Model implements AsignadoAGerente
{
    /** @use HasFactory<MedicionKpiFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'mediciones_kpi';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'indicador', 'fecha_corte', 'valor', 'origen', 'registrada_por', 'nota'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_corte' => 'immutable_date',
            'valor' => 'float',
            'origen' => OrigenMedicion::class,
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<IndicadorKpi, $this> */
    public function definicion(): BelongsTo
    {
        return $this->belongsTo(IndicadorKpi::class, 'indicador', 'clave');
    }
}
