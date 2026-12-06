<?php

namespace App\Models;

use App\Models\Casts\ListaDeEnums;
use App\Models\Enums\DominioDesempeno;
use App\Models\Enums\Fase;
use App\Models\Enums\ModoCumplimiento;
use Carbon\CarbonImmutable;
use Database\Factories\DefinicionEntregableFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Entregable de una fase del catálogo que configura el Superadmin (spec 003, data-model.md →
 * definiciones_entregables; research D-04, D-12). Se identifica por una clave estable.
 *
 * @property string $id
 * @property string $clave
 * @property Fase $fase
 * @property string $nombre
 * @property string $descripcion
 * @property list<DominioDesempeno> $dominios
 * @property bool $obligatorio
 * @property bool $activo
 * @property ModoCumplimiento $modo
 * @property string|null $spec
 * @property int $orden
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class DefinicionEntregable extends Model
{
    /** @use HasFactory<DefinicionEntregableFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected $table = 'definiciones_entregables';

    /** @var list<string> */
    protected $fillable = ['clave', 'fase', 'nombre', 'descripcion', 'dominios', 'obligatorio', 'activo', 'modo', 'spec', 'orden'];

    /** @var array<string, mixed> */
    protected $attributes = ['activo' => true, 'obligatorio' => true, 'spec' => null];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fase' => Fase::class,
            'modo' => ModoCumplimiento::class,
            'dominios' => ListaDeEnums::class.':'.DominioDesempeno::class,
            'obligatorio' => 'boolean',
            'activo' => 'boolean',
            'orden' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    public function esManual(): bool
    {
        return $this->modo === ModoCumplimiento::Manual;
    }
}
