<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Models\Enums\EstadoRiesgo;
use App\Models\Enums\EstrategiaRiesgo;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\RiesgoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Riesgo del registro de riesgos. La severidad (probabilidad × impacto) la calcula la spec 006. Embebe disparadores y seguimientos.
 *
 * Contrato del dominio de la spec 003 (data-model.md → riesgos; research D-15) para la spec 006.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $codigo
 * @property string $descripcion
 * @property string $tipo
 * @property int $probabilidad
 * @property int $impacto
 * @property int $severidad
 * @property EstrategiaRiesgo $estrategia
 * @property string $plan_respuesta
 * @property string|null $responsable_miembro_id
 * @property list<string> $disparadores
 * @property EstadoRiesgo $estado
 * @property list<array{fecha: string, estado: string, nota: string, registrado_por: array{id: string|null, nombre: string}}> $seguimientos
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Riesgo extends Model implements AsignadoAGerente
{
    /** @use HasFactory<RiesgoFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'riesgos';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'codigo', 'descripcion', 'tipo', 'probabilidad', 'impacto', 'severidad', 'estrategia', 'plan_respuesta', 'responsable_miembro_id', 'disparadores', 'estado', 'seguimientos'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'probabilidad' => 'integer',
            'impacto' => 'integer',
            'severidad' => 'integer',
            'estrategia' => EstrategiaRiesgo::class,
            'estado' => EstadoRiesgo::class,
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
