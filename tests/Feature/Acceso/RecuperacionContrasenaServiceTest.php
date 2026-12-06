<?php

use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Notifications\Acceso\RestablecerContrasena;
use App\Services\Acceso\RecuperacionContrasenaService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Acceso\Dobles\CorreoCaido;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

beforeEach(function () {
    Notification::fake();
    foreach (['ana@pmbok.local', 'nadie@pmbok.local', 'baja@pmbok.local'] as $correo) {
        RateLimiter::clear(RecuperacionContrasenaService::claveDelLimite($correo));
    }
    $this->servicio = app(RecuperacionContrasenaService::class);
    $this->usuario = User::factory()->create(['email' => 'ana@pmbok.local', 'password' => 'Antigua-123']);
});

function tokenPara(User $usuario): string
{
    return Password::broker()->createToken($usuario);
}

function erroresDeRestablecer(callable $accion): array
{
    try {
        $accion();
    } catch (ValidationException $error) {
        return $error->errors();
    }

    throw new RuntimeException('Se esperaba una ValidationException.');
}

it('envía el enlace a una cuenta activa y lo registra', function () {
    expect($this->servicio->solicitarEnlace(' ANA@pmbok.local '))->toBe(RecuperacionContrasenaService::ENVIADO);

    Notification::assertSentTo($this->usuario, RestablecerContrasena::class);
    $registro = RegistroAuditoria::query()->where('accion', 'acceso.contrasena.enlace_solicitado')->firstOrFail();
    expect($registro->datos)->toBe(['enviado' => true])
        ->and($registro->actor_correo)->toBe('ana@pmbok.local')
        ->and($registro->elemento_id)->toBe((string) $this->usuario->getKey());
});

it('responde igual y no envía nada a una cuenta inexistente o desactivada', function (string $correo) {
    User::factory()->desactivado()->create(['email' => 'baja@pmbok.local']);

    expect($this->servicio->solicitarEnlace($correo))->toBe(RecuperacionContrasenaService::ENVIADO);

    Notification::assertNothingSent();
    expect(RegistroAuditoria::query()->where('accion', 'acceso.contrasena.enlace_solicitado')->firstOrFail()->datos)
        ->toBe(['enviado' => false]);
})->with(['inexistente' => 'nadie@pmbok.local', 'desactivada' => 'baja@pmbok.local']);

it('pide esperar un minuto entre peticiones, exista o no la cuenta', function (string $correo) {
    $this->servicio->solicitarEnlace($correo);

    expect($this->servicio->solicitarEnlace($correo))->toBe(RecuperacionContrasenaService::ESPERAR);

    $this->travel(61)->seconds();
    expect($this->servicio->solicitarEnlace($correo))->toBe(RecuperacionContrasenaService::ENVIADO);
})->with(['existente' => 'ana@pmbok.local', 'inexistente' => 'nadie@pmbok.local']);

it('restablece la contraseña, borra el enlace, renueva el remember_token, lo audita e inicia sesión', function () {
    Event::fake([PasswordReset::class]);
    $tokenRecordar = $this->usuario->remember_token;

    $this->servicio->restablecer('ana@pmbok.local', tokenPara($this->usuario), 'Nueva-12345');

    $usuario = $this->usuario->fresh();
    expect(Hash::check('Nueva-12345', $usuario->password))->toBeTrue()
        ->and($usuario->remember_token)->not->toBe($tokenRecordar)
        ->and(DB::connection('mongodb')->table('password_reset_tokens')->count())->toBe(0)
        ->and(Auth::id())->toBe($usuario->getKey());

    Event::assertDispatched(PasswordReset::class);
    $registro = RegistroAuditoria::query()->where('accion', 'acceso.contrasena.restablecida')->firstOrFail();
    expect($registro->cambios)->toBe([['campo' => 'password', 'anterior' => '(valor protegido)', 'nuevo' => '(valor protegido)']])
        ->and($registro->actor_id)->toBe((string) $usuario->getKey());
});

it('rechaza un enlace manipulado, usado, caducado o sustituido por otro', function (string $caso) {
    $token = tokenPara($this->usuario);

    match ($caso) {
        'manipulado' => $token .= 'x',
        'usado' => $this->servicio->restablecer('ana@pmbok.local', $token, 'Nueva-12345'),
        'caducado' => $this->travel(61)->minutes(),
        'sustituido' => tokenPara($this->usuario),
    };
    Auth::logout();

    expect(erroresDeRestablecer(fn () => $this->servicio->restablecer('ana@pmbok.local', $token, 'Otra-123456')))
        ->toBe(['email' => ['El enlace no es válido o ha caducado. Pide uno nuevo.']]);
    expect(Hash::check('Otra-123456', $this->usuario->fresh()->password))->toBeFalse();
})->with(['manipulado', 'usado', 'caducado', 'sustituido']);

it('no restablece la contraseña de una cuenta desactivada', function () {
    $token = tokenPara($this->usuario);
    $this->usuario->update(['activo' => false]);

    expect(erroresDeRestablecer(fn () => $this->servicio->restablecer('ana@pmbok.local', $token, 'Nueva-12345')))->toHaveKey('email');
    expect(Auth::check())->toBeFalse();
});

it('no cambia la contraseña ni inicia sesión si la auditoría falla', function () {
    $token = tokenPara($this->usuario);
    RegistroAuditoria::creating(fn () => throw new RuntimeException('MongoDB no responde'));

    expect(fn () => $this->servicio->restablecer('ana@pmbok.local', $token, 'Nueva-12345'))->toThrow(RuntimeException::class);

    expect(Hash::check('Antigua-123', $this->usuario->fresh()->password))->toBeTrue()
        ->and(Auth::check())->toBeFalse();
});

it('envía el enlace aunque la auditoría falle, y deja el error en el log (FR-030)', function () {
    Log::spy();
    RegistroAuditoria::creating(fn () => throw new RuntimeException('MongoDB no responde'));

    expect($this->servicio->solicitarEnlace('ana@pmbok.local'))->toBe(RecuperacionContrasenaService::ENVIADO);

    Notification::assertSentTo($this->usuario, RestablecerContrasena::class);
    Log::shouldHaveReceived('error')->once();
});

it('responde igual aunque el correo no salga, y lo deja en el log y en la bitácora (FR-007, FR-030)', function () {
    Log::spy();
    CorreoCaido::activar();

    expect($this->servicio->solicitarEnlace('ana@pmbok.local'))->toBe(RecuperacionContrasenaService::ENVIADO);

    Log::shouldHaveReceived('error')->once();
    expect(RegistroAuditoria::query()->where('accion', 'acceso.contrasena.enlace_solicitado')->firstOrFail()->datos)
        ->toMatchArray(['enviado' => false]);
});
