<?php

namespace App\Models;

use App\Models\Casts\ListaDeEnums;
use App\Models\Concerns\PerteneceAProyecto;
use App\Models\Enums\EstadoSolicitudCambio;
use App\Models\Enums\TipoLineaBase;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\SolicitudCambioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Solicitud de cambio. Embebe el análisis de impacto y la decisión; las líneas base que genera son documentos propios.
 *
 * Contrato del dominio de la spec 003 (data-model.md → solicitudes_cambio; research D-15) para la spec 008.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $codigo
 * @property string $titulo
 * @property string $descripcion
 * @property string $justificacion
 * @property list<TipoLineaBase> $lineas_afectadas
 * @property array{alcance: string, cronograma_dias: int, costo_centavos: int, riesgos: string, calidad: string} $impacto
 * @property EstadoSolicitudCambio $estado
 * @property array{id: string|null, nombre: string} $solicitada_por
 * @property CarbonImmutable $solicitada_en
 * @property array{por: array{id: string|null, nombre: string}, en: string, comentario: string}|null $decision
 * @property list<string> $lineas_base_generadas
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class SolicitudCambio extends Model implements AsignadoAGerente
{
    /** @use HasFactory<SolicitudCambioFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'solicitudes_cambio';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'codigo', 'titulo', 'descripcion', 'justificacion', 'lineas_afectadas', 'impacto', 'estado', 'solicitada_por', 'solicitada_en', 'decision', 'lineas_base_generadas'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lineas_afectadas' => ListaDeEnums::class.':'.TipoLineaBase::class,
            'estado' => EstadoSolicitudCambio::class,
            'solicitada_en' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
