<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\RegistroAuditoriaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use LogicException;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Entrada inmutable de la bitácora de auditoría (spec 002, data-model.md → auditoria; research D-13).
 * Solo la crea App\Services\Acceso\Auditoria\Auditoria.
 *
 * @property string $id
 * @property CarbonImmutable $ocurrido_en
 * @property string $accion
 * @property string $descripcion_accion
 * @property string|null $actor_id
 * @property string $actor_nombre
 * @property string|null $actor_correo
 * @property string|null $actor_rol
 * @property string|null $elemento_tipo
 * @property string|null $elemento_id
 * @property string|null $elemento_descripcion
 * @property string|null $proyecto_id
 * @property list<array{campo: string, anterior: mixed, nuevo: mixed}> $cambios
 * @property array<string, mixed> $datos
 * @property string|null $ip
 * @property string|null $navegador
 */
class RegistroAuditoria extends Model
{
    /** @use HasFactory<RegistroAuditoriaFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'auditoria';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'ocurrido_en', 'accion', 'descripcion_accion',
        'actor_id', 'actor_nombre', 'actor_correo', 'actor_rol',
        'elemento_tipo', 'elemento_id', 'elemento_descripcion', 'proyecto_id',
        'cambios', 'datos', 'ip', 'navegador',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['ocurrido_en' => 'immutable_datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('La bitácora de auditoría es inmutable: no se puede modificar una entrada.'));
        static::deleting(fn () => throw new LogicException('La bitácora de auditoría es inmutable: no se puede borrar una entrada.'));
    }
}
