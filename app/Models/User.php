<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use MongoDB\Laravel\Auth\User as Authenticatable;

/**
 * Usuario del sistema (spec 002, data-model.md → users; research D-05).
 *
 * @property string $id
 * @property string $name
 * @property string $email
 * @property string|null $password
 * @property string|null $remember_token
 * @property Rol $rol
 * @property bool $activo
 * @property CarbonImmutable|null $desactivado_en
 * @property CarbonImmutable|null $ultimo_acceso_en
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $connection = 'mongodb';

    protected $table = 'users';

    /** @var list<string> */
    protected $fillable = ['name', 'email', 'password', 'rol', 'activo', 'desactivado_en', 'ultimo_acceso_en'];

    /** @var list<string> */
    protected $hidden = ['password', 'remember_token'];

    /** @var array<string, mixed> */
    protected $attributes = ['activo' => true];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'rol' => Rol::class,
            'activo' => 'boolean',
            'desactivado_en' => 'immutable_datetime',
            'ultimo_acceso_en' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /** Minúsculas y sin espacios alrededor: `Ana@X.com` y `ana@x.com` son la misma cuenta. */
    public static function normalizarCorreo(string $correo): string
    {
        return mb_strtolower(trim($correo));
    }

    /**
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (string $valor) => self::normalizarCorreo($valor));
    }

    public function esSuperadmin(): bool
    {
        return $this->activo && $this->rol === Rol::Superadmin;
    }

    public function esGerente(): bool
    {
        return $this->activo && $this->rol === Rol::Administrador;
    }
}
