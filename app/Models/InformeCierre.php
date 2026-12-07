<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\InformeCierreFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Informe final del proyecto (1:1). Embebe la comparación con las líneas base.
 *
 * Contrato del dominio de la spec 003 (data-model.md → informes_cierre; research D-15) para la spec 009.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $resumen
 * @property array<string, array<string, mixed>> $comparacion
 * @property string $conclusiones
 * @property CarbonImmutable|null $aprobado_en
 * @property array{id: string|null, nombre: string}|null $aprobado_por
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class InformeCierre extends Model implements AsignadoAGerente
{
    /** @use HasFactory<InformeCierreFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'informes_cierre';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'resumen', 'comparacion', 'conclusiones', 'aprobado_en', 'aprobado_por'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aprobado_en' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
