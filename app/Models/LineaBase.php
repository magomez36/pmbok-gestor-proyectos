<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Models\Enums\TipoLineaBase;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\LineaBaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Versión inmutable de una línea base de alcance, cronograma o costo. Embebe una instantánea completa; un cambio aprobado crea una versión nueva.
 *
 * Contrato del dominio de la spec 003 (data-model.md → lineas_base; research D-15) para la spec 006.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property TipoLineaBase $tipo
 * @property int $version
 * @property bool $vigente
 * @property CarbonImmutable $aprobada_en
 * @property array{id: string|null, nombre: string} $aprobada_por
 * @property string|null $solicitud_cambio_id
 * @property string|null $motivo
 * @property array<string, mixed> $contenido
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class LineaBase extends Model implements AsignadoAGerente
{
    /** @use HasFactory<LineaBaseFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'lineas_base';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'tipo', 'version', 'vigente', 'aprobada_en', 'aprobada_por', 'solicitud_cambio_id', 'motivo', 'contenido'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoLineaBase::class,
            'version' => 'integer',
            'vigente' => 'boolean',
            'aprobada_en' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<SolicitudCambio, $this> */
    public function solicitudCambio(): BelongsTo
    {
        return $this->belongsTo(SolicitudCambio::class, 'solicitud_cambio_id');
    }
}
