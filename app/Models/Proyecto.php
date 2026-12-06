<?php

namespace App\Models;

use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Database\Factories\ProyectoFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Relations\BelongsTo;
use MongoDB\Laravel\Relations\HasMany;
use MongoDB\Laravel\Relations\HasOne;

/**
 * Proyecto del portafolio (spec 003, data-model.md → proyectos; research D-07, D-10).
 *
 * Embebe su historial de fases (`transiciones`). `fase`, `estado`, `fase_iniciada_en`, `cerrado_en` y
 * `transiciones` solo los cambia el motor de fases (App\Services\Portafolio\Fases\MotorFases); las
 * factories y los seeders de la 003 son la única excepción.
 *
 * @property string $id
 * @property string $codigo
 * @property string $nombre
 * @property string|null $descripcion
 * @property string $gerente_id
 * @property EstadoProyecto $estado
 * @property Fase $fase
 * @property CarbonImmutable $fase_iniciada_en
 * @property list<array{id: string, tipo: string, desde: string, hacia: string|null, aprobacion: array{fecha: string, nombre: string, rol: string}|null, comentario: string, registrada_por: array{id: string|null, nombre: string}, registrada_en: string, entregables_completos: list<string>}> $transiciones
 * @property CarbonImmutable|null $cerrado_en
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User|null $gerente
 */
class Proyecto extends Model implements AsignadoAGerente
{
    /** @use HasFactory<ProyectoFactory> */
    use HasFactory;

    public const PATRON_CODIGO = '/^[A-Z0-9-]{3,20}$/';

    protected $connection = 'mongodb';

    protected $table = 'proyectos';

    /**
     * La fase, su inicio, el historial y la fecha de cierre no se asignan en bloque: solo los escribe
     * MotorFases (y el alta, con forceCreate). Así nadie los cambia sin querer con update() (FR-021).
     *
     * @var list<string>
     */
    protected $fillable = ['codigo', 'nombre', 'descripcion', 'gerente_id', 'estado'];

    /** @var array<string, mixed> */
    protected $attributes = [
        'estado' => 'en_curso',
        'fase' => 'inicio',
        'transiciones' => [],
        'cerrado_en' => null,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => EstadoProyecto::class,
            'fase' => Fase::class,
            'fase_iniciada_en' => 'immutable_datetime',
            'cerrado_en' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** Mayúsculas y sin espacios alrededor: `pry-001` y `PRY-001` son el mismo código (FR-001). */
    public static function normalizarCodigo(string $codigo): string
    {
        return mb_strtoupper(trim($codigo));
    }

    /**
     * @return Attribute<string, string>
     */
    protected function codigo(): Attribute
    {
        return Attribute::make(set: fn (string $valor) => self::normalizarCodigo($valor));
    }

    public function gerenteAsignadoId(): ?string
    {
        return $this->gerente_id;
    }

    public function estaCerrado(): bool
    {
        return $this->estado === EstadoProyecto::Cerrado;
    }

    public function estaEnPausa(): bool
    {
        return $this->estado === EstadoProyecto::EnPausa;
    }

    /** Texto con el que el proyecto aparece en la bitácora y en los mensajes. */
    public function descripcionCorta(): string
    {
        return "{$this->codigo} · {$this->nombre}";
    }

    /** @return BelongsTo<User, $this> */
    public function gerente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'gerente_id');
    }

    /** @return HasMany<EntregableProyecto, $this> */
    public function entregables(): HasMany
    {
        return $this->hasMany(EntregableProyecto::class, 'proyecto_id');
    }

    /** @return HasMany<MedicionKpi, $this> */
    public function mediciones(): HasMany
    {
        return $this->hasMany(MedicionKpi::class, 'proyecto_id');
    }

    /** @return HasOne<ActaConstitucion, $this> */
    public function acta(): HasOne
    {
        return $this->hasOne(ActaConstitucion::class, 'proyecto_id');
    }

    /** @return HasMany<Interesado, $this> */
    public function interesados(): HasMany
    {
        return $this->hasMany(Interesado::class, 'proyecto_id');
    }

    /** @return HasOne<PlanProyecto, $this> */
    public function plan(): HasOne
    {
        return $this->hasOne(PlanProyecto::class, 'proyecto_id');
    }

    /** @return HasMany<MiembroEquipo, $this> */
    public function miembros(): HasMany
    {
        return $this->hasMany(MiembroEquipo::class, 'proyecto_id');
    }

    /** @return HasMany<ElementoAlcance, $this> */
    public function elementosAlcance(): HasMany
    {
        return $this->hasMany(ElementoAlcance::class, 'proyecto_id');
    }

    /** @return HasMany<Actividad, $this> */
    public function actividades(): HasMany
    {
        return $this->hasMany(Actividad::class, 'proyecto_id');
    }

    /** @return HasMany<PartidaPresupuesto, $this> */
    public function partidas(): HasMany
    {
        return $this->hasMany(PartidaPresupuesto::class, 'proyecto_id');
    }

    /** @return HasMany<AsignacionRaci, $this> */
    public function asignacionesRaci(): HasMany
    {
        return $this->hasMany(AsignacionRaci::class, 'proyecto_id');
    }

    /** @return HasMany<Riesgo, $this> */
    public function riesgos(): HasMany
    {
        return $this->hasMany(Riesgo::class, 'proyecto_id');
    }

    /** @return HasMany<Comunicacion, $this> */
    public function comunicaciones(): HasMany
    {
        return $this->hasMany(Comunicacion::class, 'proyecto_id');
    }

    /** @return HasMany<LineaBase, $this> */
    public function lineasBase(): HasMany
    {
        return $this->hasMany(LineaBase::class, 'proyecto_id');
    }

    /** @return HasMany<Tarea, $this> */
    public function tareas(): HasMany
    {
        return $this->hasMany(Tarea::class, 'proyecto_id');
    }

    /** @return HasMany<RegistroHoras, $this> */
    public function registrosHoras(): HasMany
    {
        return $this->hasMany(RegistroHoras::class, 'proyecto_id');
    }

    /** @return HasMany<CostoReal, $this> */
    public function costos(): HasMany
    {
        return $this->hasMany(CostoReal::class, 'proyecto_id');
    }

    /** @return HasMany<Incidente, $this> */
    public function incidentes(): HasMany
    {
        return $this->hasMany(Incidente::class, 'proyecto_id');
    }

    /** @return HasMany<EntregableProducto, $this> */
    public function entregablesProducto(): HasMany
    {
        return $this->hasMany(EntregableProducto::class, 'proyecto_id');
    }

    /** @return HasMany<SolicitudCambio, $this> */
    public function solicitudesCambio(): HasMany
    {
        return $this->hasMany(SolicitudCambio::class, 'proyecto_id');
    }

    /** @return HasMany<LeccionAprendida, $this> */
    public function lecciones(): HasMany
    {
        return $this->hasMany(LeccionAprendida::class, 'proyecto_id');
    }

    /** @return HasOne<InformeCierre, $this> */
    public function informeCierre(): HasOne
    {
        return $this->hasOne(InformeCierre::class, 'proyecto_id');
    }
}
