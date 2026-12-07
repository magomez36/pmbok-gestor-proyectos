<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAProyecto;
use App\Models\Enums\EstadoActa;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\ActaConstitucionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Acta de constitución del proyecto (1:1). Embebe el sponsor, los supuestos, las restricciones y la aprobación.
 *
 * Contrato del dominio de la spec 003 (data-model.md → actas_constitucion; research D-15) para la spec 004.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property string $objetivo
 * @property string $justificacion
 * @property string $alcance_alto_nivel
 * @property int $presupuesto_preliminar_centavos
 * @property CarbonImmutable $fecha_inicio_preliminar
 * @property CarbonImmutable $fecha_fin_preliminar
 * @property array{nombre: string, cargo: string, correo: string|null} $patrocinador
 * @property list<string> $supuestos
 * @property list<string> $restricciones
 * @property EstadoActa $estado
 * @property array{aprobada_por: string, aprobada_en: string, comentario: string, registrada_por: array{id: string|null, nombre: string}}|null $aprobacion
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class ActaConstitucion extends Model implements AsignadoAGerente
{
    /** @use HasFactory<ActaConstitucionFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'actas_constitucion';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'objetivo', 'justificacion', 'alcance_alto_nivel', 'presupuesto_preliminar_centavos', 'fecha_inicio_preliminar', 'fecha_fin_preliminar', 'patrocinador', 'supuestos', 'restricciones', 'estado', 'aprobacion'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'presupuesto_preliminar_centavos' => 'integer',
            'fecha_inicio_preliminar' => 'immutable_date',
            'fecha_fin_preliminar' => 'immutable_date',
            'estado' => EstadoActa::class,
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
