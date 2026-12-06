<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\InteresadoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Interesado del proyecto con su poder, su interés y su estrategia de involucramiento.
 *
 * Contrato del dominio de la spec 003 (data-model.md → interesados; research D-15) para la spec 004.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $nombre
 * @property string $cargo
 * @property string $organizacion
 * @property string|null $correo
 * @property bool $es_interno
 * @property int $poder
 * @property int $interes
 * @property string $estrategia
 * @property bool $es_patrocinador
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Interesado extends Model implements AsignadoAGerente
{
    /** @use HasFactory<InteresadoFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'interesados';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'nombre', 'cargo', 'organizacion', 'correo', 'es_interno', 'poder', 'interes', 'estrategia', 'es_patrocinador'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'es_interno' => 'boolean',
            'poder' => 'integer',
            'interes' => 'integer',
            'es_patrocinador' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
