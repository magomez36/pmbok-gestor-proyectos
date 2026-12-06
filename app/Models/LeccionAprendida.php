<?php

namespace App\Models;

use App\Models\Casts\ListaDeEnums;
use App\Models\Concerns\PerteneceAProyecto;
use App\Models\Enums\DominioDesempeno;
use App\Models\Enums\Fase;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\LeccionAprendidaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Lección aprendida. La categoría es una clave del catálogo categorias_leccion.
 *
 * Contrato del dominio de la spec 003 (data-model.md → lecciones_aprendidas; research D-15) para la spec 008, 009.
 * Sin lógica de negocio: guarda lo que calcula la spec dueña. Pertenece a un proyecto y aplica su regla
 * de acceso (Gates `proyecto.*` de la 002).
 *
 * @property string $id
 * @property string $proyecto_id
 * @property Fase $fase
 * @property string $titulo
 * @property string $descripcion
 * @property string $categoria
 * @property bool $es_positiva
 * @property string $recomendacion
 * @property list<DominioDesempeno> $dominios
 * @property array{id: string|null, nombre: string} $registrada_por
 * @property CarbonImmutable $registrada_en
 * @property bool $consolidada
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class LeccionAprendida extends Model implements AsignadoAGerente
{
    /** @use HasFactory<LeccionAprendidaFactory> */
    use HasFactory, PerteneceAProyecto;

    protected $connection = 'mongodb';

    protected $table = 'lecciones_aprendidas';

    /** @var list<string> */
    protected $fillable = ['proyecto_id', 'fase', 'titulo', 'descripcion', 'categoria', 'es_positiva', 'recomendacion', 'dominios', 'registrada_por', 'registrada_en', 'consolidada'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fase' => Fase::class,
            'es_positiva' => 'boolean',
            'dominios' => ListaDeEnums::class.':'.DominioDesempeno::class,
            'registrada_en' => 'immutable_datetime',
            'consolidada' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
