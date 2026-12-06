<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\CatalogoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Catálogo de valores que el Superadmin podrá ajustar (spec 003, data-model.md → catalogos;
 * research D-22): tipos de riesgo, categorías de presupuesto, tipos de costo y categorías de
 * lecciones. Los modelos guardan la clave del valor. La pantalla de edición es de la spec 010.
 *
 * @property string $id
 * @property string $tipo
 * @property string $nombre
 * @property list<array{clave: string, nombre: string, activo: bool}> $valores
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Catalogo extends Model
{
    /** @use HasFactory<CatalogoFactory> */
    use HasFactory;

    public const TIPOS_RIESGO = 'tipos_riesgo';

    public const CATEGORIAS_PRESUPUESTO = 'categorias_presupuesto';

    public const TIPOS_COSTO = 'tipos_costo';

    public const CATEGORIAS_LECCION = 'categorias_leccion';

    protected $connection = 'mongodb';

    protected $table = 'catalogos';

    /** @var list<string> */
    protected $fillable = ['tipo', 'nombre', 'valores'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }

    /**
     * Claves de los valores activos de un catálogo, en su orden (vacío si el catálogo no existe).
     *
     * @return list<string>
     */
    public static function claves(string $tipo): array
    {
        $catalogo = self::query()->where('tipo', $tipo)->first();

        return $catalogo === null ? [] : array_values(array_map(
            fn (array $valor) => $valor['clave'],
            array_filter($catalogo->valores, fn (array $valor) => $valor['activo']),
        ));
    }
}
