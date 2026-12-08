<?php

use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Despliegue\DemostracionDesplegada;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 011, historia 5: datos de demostración del entorno desplegado (data-model.md §4; research D-05,
// D-25; FR-030 a FR-033).

const CONTRASENA_DEMO = 'demostracion-segura-2026';

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    config(['despliegue.demostracion.habilitada' => true, 'despliegue.demostracion.contrasena' => CONTRASENA_DEMO]);
});

function demostracion(): DemostracionDesplegada
{
    return app(DemostracionDesplegada::class);
}

/** @return list<string> */
function correosDemostracion(): array
{
    return array_map(fn (array $usuario) => $usuario[0], UsuariosDePruebaSeeder::USUARIOS);
}

it('no hace nada si la demostración está desactivada', function () {
    config(['despliegue.demostracion.habilitada' => false]);

    $resultado = demostracion()->preparar();

    expect($resultado->aplicada)->toBeFalse()
        ->and($resultado->motivo)->toBe('Demostración desactivada')
        ->and(User::query()->count())->toBe(0)
        ->and(Proyecto::query()->count())->toBe(0);
});

it('no hace nada si la contraseña falta, es corta o es la pública de local', function (?string $contrasena, string $motivo) {
    config(['despliegue.demostracion.contrasena' => $contrasena]);

    $resultado = demostracion()->preparar();

    expect($resultado->aplicada)->toBeFalse()
        ->and($resultado->motivo)->toBe($motivo)
        ->and(User::query()->count())->toBe(0)
        ->and(Proyecto::query()->count())->toBe(0);
})->with([
    'ausente' => [null, 'DEMO_CONTRASENA falta o es demasiado corta (mínimo 12)'],
    '11 caracteres' => ['abcdefghijk', 'DEMO_CONTRASENA falta o es demasiado corta (mínimo 12)'],
    'la pública de local' => [UsuariosDePruebaSeeder::CONTRASENA, 'DEMO_CONTRASENA no puede ser la contraseña pública del entorno local'],
]);

it('rechaza la contraseña pública aunque se alargue con espacios', function () {
    config(['despliegue.demostracion.contrasena' => '  '.UsuariosDePruebaSeeder::CONTRASENA.'  ']);

    expect(demostracion()->preparar()->aplicada)->toBeFalse()
        ->and(User::query()->count())->toBe(0);
});

it('crea los 4 usuarios con la contraseña del entorno y los 5 proyectos', function () {
    $resultado = demostracion()->preparar();

    expect($resultado->aplicada)->toBeTrue()
        ->and($resultado->usuariosCreados)->toBe(4)
        ->and($resultado->usuariosReparados)->toBe(0)
        ->and($resultado->proyectosCreados)->toBe(5);

    foreach (UsuariosDePruebaSeeder::USUARIOS as [$correo, $nombre, $rol]) {
        $usuario = User::query()->where('email', $correo)->firstOrFail();

        expect($usuario->name)->toBe($nombre)
            ->and($usuario->rol)->toBe($rol)
            ->and($usuario->activo)->toBeTrue()
            ->and(Hash::check(CONTRASENA_DEMO, (string) $usuario->password))->toBeTrue()
            ->and(Hash::check(UsuariosDePruebaSeeder::CONTRASENA, (string) $usuario->password))->toBeFalse();
    }

    expect(Proyecto::query()->orderBy('codigo')->pluck('codigo')->all())->toBe(ProyectosDemostracionSeeder::CODIGOS);
});

it('audita el alta de cada usuario con el origen de la demostración desplegada', function () {
    demostracion()->preparar();

    $altas = RegistroAuditoria::query()->where('accion', 'acceso.usuario.creado')->get();

    expect($altas)->toHaveCount(4)
        ->and($altas->pluck('datos.origen')->unique()->all())->toBe(['demostración desplegada'])
        ->and($altas->pluck('elemento_descripcion')->filter()->count())->toBe(4);
});

it('es idempotente: una segunda ejecución no duplica nada', function () {
    demostracion()->preparar();
    $registros = RegistroAuditoria::query()->count();

    $resultado = demostracion()->preparar();

    expect($resultado->usuariosCreados)->toBe(0)
        ->and($resultado->usuariosReparados)->toBe(0)
        ->and($resultado->proyectosCreados)->toBe(0)
        ->and(User::query()->whereIn('email', correosDemostracion())->count())->toBe(4)
        ->and(Proyecto::query()->count())->toBe(5)
        ->and(RegistroAuditoria::query()->count())->toBe($registros);
});

it('reactiva un usuario inactivo y restablece una contraseña cambiada, con auditoría', function () {
    demostracion()->preparar();
    User::query()->where('email', 'gerente2@pmbok.local')->firstOrFail()->forceFill(['activo' => false, 'desactivado_en' => now()])->save();
    User::query()->where('email', 'gerente3@pmbok.local')->firstOrFail()->forceFill(['password' => 'otra-contrasena-distinta'])->save();

    $resultado = demostracion()->preparar();

    $gerente2 = User::query()->where('email', 'gerente2@pmbok.local')->firstOrFail();
    $gerente3 = User::query()->where('email', 'gerente3@pmbok.local')->firstOrFail();

    expect($resultado->usuariosReparados)->toBe(2)
        ->and($gerente2->activo)->toBeTrue()
        ->and($gerente2->desactivado_en)->toBeNull()
        ->and(Hash::check(CONTRASENA_DEMO, (string) $gerente3->password))->toBeTrue();

    $reactivacion = RegistroAuditoria::query()->where('accion', 'acceso.usuario.reactivado')->sole();
    expect($reactivacion->elemento_id)->toBe($gerente2->id)
        ->and($reactivacion->cambios)->toBe([['campo' => 'activo', 'anterior' => false, 'nuevo' => true]])
        ->and($reactivacion->datos)->toBe(['origen' => 'demostración desplegada']);

    $restablecimiento = RegistroAuditoria::query()->where('accion', 'despliegue.demostracion.contrasena_restablecida')->sole();
    expect($restablecimiento->elemento_id)->toBe($gerente3->id)
        ->and($restablecimiento->cambios)->toBe([])
        ->and($restablecimiento->datos)->toBe(['origen' => 'demostración desplegada']);
});

it('no toca un proyecto de demostración que ya existe aunque se haya modificado', function () {
    demostracion()->preparar();
    $proyecto = Proyecto::query()->where('codigo', 'PRY-001')->firstOrFail();
    $proyecto->forceFill(['nombre' => 'Cambiado por el profesor'])->save();

    demostracion()->preparar();

    expect(Proyecto::query()->where('codigo', 'PRY-001')->firstOrFail()->nombre)->toBe('Cambiado por el profesor')
        ->and(Proyecto::query()->where('codigo', 'PRY-001')->count())->toBe(1);
});

it('crea solo los proyectos que faltan', function () {
    demostracion()->preparar();
    Proyecto::query()->where('codigo', 'PRY-005')->firstOrFail()->forceFill(['codigo' => 'PRY-099'])->save();

    expect(demostracion()->preparar()->proyectosCreados)->toBe(1)
        ->and(Proyecto::query()->where('codigo', 'PRY-005')->count())->toBe(1);
});

it('funciona en producción, donde los seeders de local siguen sin crear nada', function () {
    app()->detectEnvironment(fn () => 'production');

    // Directamente, sin db:seed, que en producción pediría confirmación.
    foreach ([UsuariosDePruebaSeeder::class, ProyectosDemostracionSeeder::class] as $seeder) {
        app($seeder)->setContainer(app())->__invoke();
    }
    expect(User::query()->count())->toBe(0)
        ->and(Proyecto::query()->count())->toBe(0);

    expect(demostracion()->preparar()->aplicada)->toBeTrue()
        ->and(User::query()->count())->toBe(4)
        ->and(Proyecto::query()->count())->toBe(5);
});
