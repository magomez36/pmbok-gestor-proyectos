<?php

use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Acceso\AutenticacionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

beforeEach(function () {
    RateLimiter::clear('ana@pmbok.local|10.0.0.1');
    $this->servicio = app(AutenticacionService::class);
    $this->usuario = User::factory()->create(['email' => 'ana@pmbok.local', 'password' => 'Secreta-123']);
});

function erroresDeInicio(callable $accion): array
{
    try {
        $accion();
    } catch (ValidationException $error) {
        return $error->errors();
    }

    throw new RuntimeException('Se esperaba una ValidationException.');
}

it('inicia sesión con credenciales correctas, guarda el último acceso y lo registra', function () {
    $this->servicio->iniciarSesion('ana@pmbok.local', 'Secreta-123', '10.0.0.1');

    expect(Auth::id())->toBe($this->usuario->getKey())
        ->and($this->usuario->fresh()->ultimo_acceso_en)->not->toBeNull();

    $registro = RegistroAuditoria::query()->where('accion', 'acceso.sesion.iniciada')->firstOrFail();
    expect($registro->actor_id)->toBe((string) $this->usuario->getKey())
        ->and($registro->elemento_id)->toBe((string) $this->usuario->getKey());
});

it('acepta el correo en mayúsculas y con espacios', function () {
    $this->servicio->iniciarSesion('  ANA@PMBOK.local ', 'Secreta-123', '10.0.0.1');

    expect(Auth::check())->toBeTrue();
});

it('rechaza con el mismo mensaje genérico y registra el motivo', function (string $correo, string $contrasena, bool $desactivar, string $motivo) {
    if ($desactivar) {
        $this->usuario->update(['activo' => false]);
    }

    $errores = erroresDeInicio(fn () => $this->servicio->iniciarSesion($correo, $contrasena, '10.0.0.1'));

    expect($errores)->toBe(['email' => ['El correo o la contraseña no son correctos.']])
        ->and(Auth::check())->toBeFalse();

    $registro = RegistroAuditoria::query()->where('accion', 'acceso.sesion.fallida')->firstOrFail();
    expect($registro->datos)->toBe(['motivo' => $motivo])
        ->and($registro->actor_correo)->toBe(mb_strtolower($correo))
        ->and($registro->actor_nombre)->toBe('Visitante');
})->with([
    'contraseña errónea' => ['ana@pmbok.local', 'otra', false, 'credenciales'],
    'correo inexistente' => ['nadie@pmbok.local', 'Secreta-123', false, 'credenciales'],
    'cuenta desactivada' => ['ana@pmbok.local', 'Secreta-123', true, 'cuenta_desactivada'],
]);

it('bloquea 60 segundos tras cinco intentos fallidos y lo registra', function () {
    foreach (range(1, 5) as $intento) {
        erroresDeInicio(fn () => $this->servicio->iniciarSesion('ana@pmbok.local', 'mal', '10.0.0.1'));
    }

    $errores = erroresDeInicio(fn () => $this->servicio->iniciarSesion('ana@pmbok.local', 'Secreta-123', '10.0.0.1'));

    expect($errores['email'][0])->toStartWith('Demasiados intentos. Vuelve a intentarlo en')
        ->and(Auth::check())->toBeFalse()
        ->and(RegistroAuditoria::query()->where('datos.motivo', 'bloqueo')->count())->toBe(1);
});

it('no inicia sesión ni guarda el último acceso si la auditoría falla', function () {
    RegistroAuditoria::creating(fn () => throw new RuntimeException('MongoDB no responde'));

    expect(fn () => $this->servicio->iniciarSesion('ana@pmbok.local', 'Secreta-123', '10.0.0.1'))
        ->toThrow(RuntimeException::class);

    expect(Auth::check())->toBeFalse()
        ->and($this->usuario->fresh()->ultimo_acceso_en)->toBeNull();
});
