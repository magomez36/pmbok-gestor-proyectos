<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Models\Enums\EnfoqueDesarrollo;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\PlanProyectoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Plan del proyecto (1:1): enfoque de desarrollo y criterios de calidad y de aceptación (embebidos).
 *
 * Contrato del dominio de la spec 003 (data-model.md → planes_proyecto; research D-15) para la spec 006.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property EnfoqueDesarrollo $enfoque
 * @property string $justificacion_enfoque
 * @property list<array{descripcion: string, metrica: string, objetivo: string}> $criterios_calidad
 * @property list<array{descripcion: string}> $criterios_aceptacion
 * @property CarbonImmutable|null $aprobado_en
 * @property array{id: string|null, nombre: string}|null $aprobado_por
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class PlanProyecto extends Model implements AsignadoAGerente
{
    /** @use HasFactory<PlanProyectoFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'planes_proyecto';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'enfoque', 'justificacion_enfoque', 'criterios_calidad', 'criterios_aceptacion', 'aprobado_en', 'aprobado_por'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enfoque' => EnfoqueDesarrollo::class,
            'aprobado_en' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
