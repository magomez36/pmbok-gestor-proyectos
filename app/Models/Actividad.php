<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\ActividadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Actividad o hito del cronograma. Embebe sus dependencias.
 *
 * Contrato del dominio de la spec 003 (data-model.md → actividades; research D-15) para la spec 006.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string|null $elemento_alcance_id
 * @property string $nombre
 * @property CarbonImmutable $inicio_planificado
 * @property CarbonImmutable $fin_planificado
 * @property bool $es_hito
 * @property list<array{actividad_id: string, tipo: string, desfase_dias: int}> $dependencias
 * @property int $valor_planificado_centavos
 * @property int $porcentaje_avance
 * @property CarbonImmutable|null $inicio_real
 * @property CarbonImmutable|null $fin_real
 * @property CarbonImmutable|null $hito_cumplido_en
 * @property string|null $responsable_miembro_id
 * @property int $orden
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Actividad extends Model implements AsignadoAGerente
{
    /** @use HasFactory<ActividadFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'actividades';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'elemento_alcance_id', 'nombre', 'inicio_planificado', 'fin_planificado', 'es_hito', 'dependencias', 'valor_planificado_centavos', 'porcentaje_avance', 'inicio_real', 'fin_real', 'hito_cumplido_en', 'responsable_miembro_id', 'orden'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inicio_planificado' => 'immutable_date',
            'fin_planificado' => 'immutable_date',
            'es_hito' => 'boolean',
            'valor_planificado_centavos' => 'integer',
            'porcentaje_avance' => 'integer',
            'inicio_real' => 'immutable_date',
            'fin_real' => 'immutable_date',
            'hito_cumplido_en' => 'immutable_date',
            'orden' => 'integer',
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
    public function responsable(): BelongsTo
    {
        return $this->belongsTo(MiembroEquipo::class, 'responsable_miembro_id');
    }
}
