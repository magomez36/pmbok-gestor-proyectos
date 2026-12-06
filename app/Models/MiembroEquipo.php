<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\MiembroEquipoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Miembro del equipo del proyecto (no es usuario del sistema). Embebe sus capacitaciones.
 *
 * Contrato del dominio de la spec 003 (data-model.md → miembros_equipo; research D-15) para la spec 006.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $nombre
 * @property string $rol
 * @property string|null $correo
 * @property int $dedicacion_porcentaje
 * @property int $costo_hora_centavos
 * @property CarbonImmutable $fecha_alta
 * @property CarbonImmutable|null $fecha_baja
 * @property list<array{nombre: string, horas: float, fecha: string}> $capacitaciones
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class MiembroEquipo extends Model implements AsignadoAGerente
{
    /** @use HasFactory<MiembroEquipoFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'miembros_equipo';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'nombre', 'rol', 'correo', 'dedicacion_porcentaje', 'costo_hora_centavos', 'fecha_alta', 'fecha_baja', 'capacitaciones'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dedicacion_porcentaje' => 'integer',
            'costo_hora_centavos' => 'integer',
            'fecha_alta' => 'immutable_date',
            'fecha_baja' => 'immutable_date',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
