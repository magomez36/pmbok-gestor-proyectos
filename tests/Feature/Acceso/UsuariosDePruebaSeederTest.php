<?php

use App\Models\RegistroAuditoria;
use App\Models\Rol;
use App\Models\User;
use App\Services\Acceso\Auditoria\Auditoria;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

it('crea 1 Superadmin y 3 gerentes activos con la contraseña documentada, a nombre del sistema', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('rol', Rol::Superadmin->value)->where('activo', true)->pluck('email')->all())->toBe(['pmo@pmbok.local'])
        ->and(User::query()->where('rol', Rol::Administrador->value)->where('activo', true)->orderBy('email')->pluck('email')->all())
        ->toBe(['gerente1@pmbok.local', 'gerente2@pmbok.local', 'gerente3@pmbok.local'])
        ->and(Hash::check(UsuariosDePruebaSeeder::CONTRASENA, User::query()->where('email', 'pmo@pmbok.local')->value('password')))->toBeTrue();

    $registros = RegistroAuditoria::query()->where('accion', 'acceso.usuario.creado')->get();
    expect($registros)->toHaveCount(4)
        ->and($registros->pluck('actor_nombre')->unique()->all())->toBe(['Sistema']);
});

it('es idempotente y no cambia contraseñas ya cambiadas', function () {
    $this->seed(UsuariosDePruebaSeeder::class);
    User::query()->where('email', 'gerente1@pmbok.local')->firstOrFail()->update(['password' => 'Cambiada-123']);

    $this->seed(UsuariosDePruebaSeeder::class);

    expect(User::query()->count())->toBe(4)
        ->and(Hash::check('Cambiada-123', User::query()->where('email', 'gerente1@pmbok.local')->value('password')))->toBeTrue()
        ->and(RegistroAuditoria::query()->count())->toBe(4);
});

it('funciona después de desconectar MongoDB, como en migrate:fresh --seed', function () {
    DB::disconnect('mongodb');

    $this->seed(UsuariosDePruebaSeeder::class);

    expect(User::query()->count())->toBe(4);
});

it('sí crea los usuarios con la llamada directa en local', function () {
    app()->detectEnvironment(fn () => 'local');

    app(UsuariosDePruebaSeeder::class)->run(app(Auditoria::class));

    expect(User::query()->count())->toBe(4);
});

it('no crea nada fuera de local y testing', function (string $entorno) {
    app()->detectEnvironment(fn () => $entorno);

    // Llamada directa: con db:seed, en producción el comando pediría confirmación antes de llegar al seeder.
    app(UsuariosDePruebaSeeder::class)->run(app(Auditoria::class));

    expect(User::query()->count())->toBe(0);
})->with(['production', 'staging', 'demo']);
