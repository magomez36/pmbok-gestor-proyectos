<?php

use App\Models\RegistroAuditoria;
use App\Models\Rol;
use App\Models\User;
use App\Notifications\Acceso\EstablecerContrasena;
use App\Services\Acceso\GestionUsuariosService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Acceso\Dobles\CorreoCaido;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

beforeEach(function () {
    Notification::fake();
    // Correo fijo: uno aleatorio podría coincidir con las búsquedas del test del listado.
    $this->superadmin = User::factory()->superadmin()->create(['name' => 'Laura Méndez', 'email' => 'laura@pmbok.local']);
    Auth::login($this->superadmin);
    $this->servicio = app(GestionUsuariosService::class);
});

function fallarAuditoria(): void
{
    RegistroAuditoria::creating(fn () => throw new RuntimeException('MongoDB no responde'));
}

function erroresDeGestion(callable $accion): array
{
    try {
        $accion();
    } catch (ValidationException $error) {
        return $error->errors();
    }

    throw new RuntimeException('Se esperaba una ValidationException.');
}

it('crea un usuario activo y sin contraseña, lo audita y le envía el enlace', function () {
    $usuario = $this->servicio->crear(['name' => 'Ana Torres', 'email' => ' ANA@pmbok.local ', 'rol' => 'administrador']);

    expect($usuario->email)->toBe('ana@pmbok.local')
        ->and($usuario->activo)->toBeTrue()
        ->and($usuario->rol)->toBe(Rol::Administrador)
        ->and($usuario->fresh()->getAttributes())->not->toHaveKey('password');

    $registro = RegistroAuditoria::query()->where('accion', 'acceso.usuario.creado')->firstOrFail();
    expect($registro->actor_id)->toBe((string) $this->superadmin->getKey())
        ->and(collect($registro->cambios)->pluck('campo')->all())->toBe(['name', 'email', 'rol', 'activo'])
        ->and($registro->cambios[0])->toBe(['campo' => 'name', 'anterior' => null, 'nuevo' => 'Ana Torres']);

    Notification::assertSentTo($usuario, EstablecerContrasena::class);
    expect(DB::connection('mongodb')->table('password_reset_tokens')->where('email', 'ana@pmbok.local')->count())->toBe(1);
});

it('no guarda el alta ni envía correo si la auditoría falla', function () {
    fallarAuditoria();

    expect(fn () => $this->servicio->crear(['name' => 'Ana', 'email' => 'ana@pmbok.local', 'rol' => 'administrador']))
        ->toThrow(RuntimeException::class);

    expect(User::query()->where('email', 'ana@pmbok.local')->exists())->toBeFalse()
        ->and(DB::connection('mongodb')->table('password_reset_tokens')->count())->toBe(0);
    Notification::assertNothingSent();
});

it('edita nombre y correo con sus valores anterior y nuevo', function () {
    $usuario = User::factory()->gerente()->create(['name' => 'Ana', 'email' => 'ana@pmbok.local']);

    $this->servicio->actualizar($usuario, ['name' => 'Ana Torres', 'email' => 'ana.torres@pmbok.local', 'rol' => 'administrador']);

    $registro = RegistroAuditoria::query()->where('accion', 'acceso.usuario.editado')->firstOrFail();
    expect($registro->cambios)->toBe([
        ['campo' => 'name', 'anterior' => 'Ana', 'nuevo' => 'Ana Torres'],
        ['campo' => 'email', 'anterior' => 'ana@pmbok.local', 'nuevo' => 'ana.torres@pmbok.local'],
    ])->and(RegistroAuditoria::query()->where('accion', 'acceso.usuario.rol_cambiado')->exists())->toBeFalse();
});

it('registra dos entradas si cambian los datos y el rol', function () {
    $usuario = User::factory()->gerente()->create(['name' => 'Ana']);

    $this->servicio->actualizar($usuario, ['name' => 'Ana Torres', 'email' => $usuario->email, 'rol' => 'superadmin']);

    expect($usuario->fresh()->rol)->toBe(Rol::Superadmin)
        ->and(RegistroAuditoria::query()->where('accion', 'acceso.usuario.editado')->count())->toBe(1)
        ->and(RegistroAuditoria::query()->where('accion', 'acceso.usuario.rol_cambiado')->firstOrFail()->cambios)
        ->toBe([['campo' => 'rol', 'anterior' => 'administrador', 'nuevo' => 'superadmin']]);
});

it('no registra nada si la edición no cambia nada', function () {
    $usuario = User::factory()->gerente()->create();

    $this->servicio->actualizar($usuario, ['name' => $usuario->name, 'email' => $usuario->email, 'rol' => 'administrador']);

    expect(RegistroAuditoria::query()->count())->toBe(0);
});

it('no aplica la edición si la auditoría falla', function () {
    $usuario = User::factory()->gerente()->create(['name' => 'Ana']);
    fallarAuditoria();

    expect(fn () => $this->servicio->actualizar($usuario, ['name' => 'Otra', 'email' => $usuario->email, 'rol' => 'superadmin']))
        ->toThrow(RuntimeException::class);

    expect($usuario->fresh()->name)->toBe('Ana')
        ->and($usuario->fresh()->rol)->toBe(Rol::Administrador);
});

it('no deja quitar el rol al último Superadmin activo', function () {
    $errores = erroresDeGestion(fn () => $this->servicio->actualizar($this->superadmin, [
        'name' => $this->superadmin->name, 'email' => $this->superadmin->email, 'rol' => 'administrador',
    ]));

    expect($errores)->toBe(['rol' => ['No puedes quitar el rol de Superadmin al último Superadmin activo.']])
        ->and($this->superadmin->fresh()->rol)->toBe(Rol::Superadmin);
});

it('deja quitar el rol a un Superadmin si queda otro activo', function () {
    $otro = User::factory()->superadmin()->create();

    $this->servicio->actualizar($otro, ['name' => $otro->name, 'email' => $otro->email, 'rol' => 'administrador']);

    expect($otro->fresh()->rol)->toBe(Rol::Administrador);
});

it('desactiva y reactiva un usuario con su fecha y su auditoría', function () {
    $usuario = User::factory()->gerente()->create();

    $this->servicio->desactivar($usuario);
    $usuario->refresh();
    expect($usuario->activo)->toBeFalse()->and($usuario->desactivado_en)->not->toBeNull();

    $this->servicio->reactivar($usuario);
    $usuario->refresh();
    expect($usuario->activo)->toBeTrue()->and($usuario->desactivado_en)->toBeNull();

    expect(RegistroAuditoria::query()->where('accion', 'acceso.usuario.desactivado')->firstOrFail()->cambios)
        ->toBe([['campo' => 'activo', 'anterior' => true, 'nuevo' => false]])
        ->and(RegistroAuditoria::query()->where('accion', 'acceso.usuario.reactivado')->firstOrFail()->cambios)
        ->toBe([['campo' => 'activo', 'anterior' => false, 'nuevo' => true]]);
});

it('no desactiva si la auditoría falla', function () {
    $usuario = User::factory()->gerente()->create();
    fallarAuditoria();

    expect(fn () => $this->servicio->desactivar($usuario))->toThrow(RuntimeException::class);
    expect($usuario->fresh()->activo)->toBeTrue();
});

it('no deja que un Superadmin se desactive a sí mismo', function () {
    User::factory()->superadmin()->create();

    expect(erroresDeGestion(fn () => $this->servicio->desactivar($this->superadmin)))
        ->toBe(['estado' => ['No puedes desactivar tu propia cuenta.']]);
});

it('no deja desactivar al último Superadmin activo', function () {
    $otro = User::factory()->superadmin()->create();
    $this->superadmin->update(['activo' => false]);

    expect(erroresDeGestion(fn () => $this->servicio->desactivar($otro)))
        ->toBe(['estado' => ['No puedes desactivar al último Superadmin activo.']]);
});

it('reenvía el enlace a un usuario activo e invalida el anterior', function () {
    $usuario = $this->servicio->crear(['name' => 'Ana', 'email' => 'ana@pmbok.local', 'rol' => 'administrador']);
    $tokenAnterior = DB::connection('mongodb')->table('password_reset_tokens')->where('email', 'ana@pmbok.local')->value('token');

    $this->travel(2)->minutes();
    $this->servicio->reenviarEnlace($usuario);

    $tokens = DB::connection('mongodb')->table('password_reset_tokens')->where('email', 'ana@pmbok.local')->pluck('token');
    expect($tokens)->toHaveCount(1)->and($tokens->first())->not->toBe($tokenAnterior);
    Notification::assertSentToTimes($usuario, EstablecerContrasena::class, 2);
    expect(RegistroAuditoria::query()->where('accion', 'acceso.usuario.enlace_reenviado')->exists())->toBeTrue();
});

it('no reenvía el enlace a un usuario desactivado', function () {
    $usuario = User::factory()->gerente()->desactivado()->create();

    expect(erroresDeGestion(fn () => $this->servicio->reenviarEnlace($usuario)))
        ->toBe(['enlace' => ['Solo se puede enviar el enlace a un usuario activo.']]);
    Notification::assertNothingSent();
});

it('lista con búsqueda escapada, filtros y orden por nombre', function () {
    User::factory()->gerente()->create(['name' => 'Carlos Ruiz', 'email' => 'carlos@pmbok.local']);
    User::factory()->gerente()->desactivado()->create(['name' => 'Diego (antiguo)', 'email' => 'diego@pmbok.local']);

    $nombres = fn (array $filtros) => $this->servicio->listar($filtros)->getCollection()->pluck('name')->all();

    expect($nombres([]))->toBe(['Carlos Ruiz', 'Diego (antiguo)', 'Laura Méndez'])
        ->and($nombres(['buscar' => 'CARLOS']))->toBe(['Carlos Ruiz'])
        ->and($nombres(['buscar' => 'diego@']))->toBe(['Diego (antiguo)'])
        ->and($nombres(['buscar' => '(antiguo']))->toBe(['Diego (antiguo)'])
        ->and($nombres(['buscar' => '.*']))->toBe([])
        ->and($nombres(['rol' => 'superadmin']))->toBe(['Laura Méndez'])
        ->and($nombres(['estado' => 'desactivados']))->toBe(['Diego (antiguo)'])
        ->and($nombres(['estado' => 'activos', 'rol' => 'administrador']))->toBe(['Carlos Ruiz']);
});

it('pagina el listado de 25 en 25', function () {
    User::factory()->count(30)->create();

    expect($this->servicio->listar([])->perPage())->toBe(25)
        ->and($this->servicio->listar([])->total())->toBe(31);
});

it('cuenta los usuarios activos por rol', function () {
    User::factory()->gerente()->count(2)->create();
    User::factory()->gerente()->desactivado()->create();

    expect($this->servicio->contarActivosPorRol())->toBe(['superadmin' => 1, 'administrador' => 2]);
});

it('no da de alta al usuario si el correo para establecer la contraseña no sale', function () {
    CorreoCaido::activar();

    expect(fn () => $this->servicio->crear(['name' => 'Ana Torres', 'email' => 'ana@pmbok.local', 'rol' => 'administrador']))
        ->toThrow(RuntimeException::class, 'El servidor de correo no responde');

    expect(User::query()->where('email', 'ana@pmbok.local')->exists())->toBeFalse()
        ->and(RegistroAuditoria::query()->where('accion', 'acceso.usuario.creado')->count())->toBe(0)
        ->and(DB::connection('mongodb')->table('password_reset_tokens')->count())->toBe(0);
});

it('no registra el reenvío ni cambia el enlace si el correo no sale', function () {
    $usuario = User::factory()->gerente()->create();
    CorreoCaido::activar();

    expect(fn () => $this->servicio->reenviarEnlace($usuario))->toThrow(RuntimeException::class);

    expect(RegistroAuditoria::query()->where('accion', 'acceso.usuario.enlace_reenviado')->count())->toBe(0)
        ->and(DB::connection('mongodb')->table('password_reset_tokens')->count())->toBe(0);
});
