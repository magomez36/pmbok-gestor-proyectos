<?php

use App\Models\User;
use App\Services\Acceso\RecuperacionContrasenaService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

beforeEach(function () {
    Notification::fake();
    RateLimiter::clear(RecuperacionContrasenaService::claveDelLimite('ana@pmbok.local'));
});

it('enlaza la recuperación desde el inicio de sesión', function () {
    $this->get('/iniciar-sesion')->assertSee(route('password.request'), false)->assertSeeText('¿Olvidaste tu contraseña?');
});

it('muestra el formulario de recuperación accesible', function () {
    $html = $this->get('/recuperar-contrasena')->assertOk()->getContent();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('<label for="campo-email"')
        ->and($html)->toContain('autocomplete="username"');
});

it('responde siempre con el mismo aviso', function (string $correo) {
    User::factory()->create(['email' => 'ana@pmbok.local']);

    $this->from('/recuperar-contrasena')->post('/recuperar-contrasena', ['email' => $correo])
        ->assertRedirect('/recuperar-contrasena')
        ->assertSessionHas('status', 'Si el correo está registrado y activo, recibirás un enlace para restablecer la contraseña. Revisa también la carpeta de spam.');
})->with(['ana@pmbok.local', 'nadie@pmbok.local']);

it('pide esperar si se repite antes de un minuto', function () {
    $this->post('/recuperar-contrasena', ['email' => 'ana@pmbok.local']);

    $this->post('/recuperar-contrasena', ['email' => 'ana@pmbok.local'])
        ->assertSessionHas('status', 'Ya enviamos una solicitud hace menos de un minuto. Espera un momento antes de pedir otra.');
});

it('muestra el formulario de nueva contraseña con el correo precargado y la política visible', function () {
    $html = $this->get('/restablecer-contrasena/abc?email=ana@pmbok.local')->assertOk()->getContent();

    expect($html)->toContain('value="ana@pmbok.local"')
        ->and($html)->toContain('name="token" value="abc"')
        ->and(substr_count($html, 'autocomplete="new-password"'))->toBe(2)
        ->and($html)->toContain('Al menos 8 caracteres');
});

it('valida la contraseña nueva en español', function (array $datos, string $mensaje) {
    $this->post('/restablecer-contrasena', [...['token' => 'abc', 'email' => 'ana@pmbok.local', 'password' => 'Nueva-12345', 'password_confirmation' => 'Nueva-12345'], ...$datos])
        ->assertSessionHasErrors(['password' => $mensaje]);
})->with([
    'corta' => [['password' => 'corta', 'password_confirmation' => 'corta'], 'El campo contraseña debe tener al menos 8 caracteres.'],
    'sin confirmar' => [['password_confirmation' => 'Otra-12345'], 'La confirmación de contraseña no coincide.'],
    'igual al correo' => [['password' => 'ana@pmbok.local', 'password_confirmation' => 'ana@pmbok.local'], 'La contraseña no puede ser igual a tu correo.'],
    'igual al correo con otras mayúsculas' => [['password' => 'Ana@PMBOK.local', 'password_confirmation' => 'Ana@PMBOK.local'], 'La contraseña no puede ser igual a tu correo.'],
]);

it('cambia la contraseña, inicia sesión y avisa', function () {
    $usuario = User::factory()->create(['email' => 'ana@pmbok.local']);
    $token = Password::broker()->createToken($usuario);

    $this->post('/restablecer-contrasena', ['token' => $token, 'email' => 'ana@pmbok.local', 'password' => 'Nueva-12345', 'password_confirmation' => 'Nueva-12345'])
        ->assertRedirect(url('/'))
        ->assertSessionHas('status', 'Tu contraseña se ha actualizado.');

    $this->assertAuthenticatedAs($usuario->fresh());
    expect(Hash::check('Nueva-12345', $usuario->fresh()->password))->toBeTrue();
});

it('explica que el enlace no vale y enlaza a pedir otro', function () {
    User::factory()->create(['email' => 'ana@pmbok.local']);

    $this->followingRedirects()->from('/restablecer-contrasena/malo?email=ana@pmbok.local')
        ->post('/restablecer-contrasena', ['token' => 'malo', 'email' => 'ana@pmbok.local', 'password' => 'Nueva-12345', 'password_confirmation' => 'Nueva-12345'])
        ->assertSeeText('El enlace no es válido o ha caducado. Pide uno nuevo.')
        ->assertSee(route('password.request'), false);

    $this->assertGuest();
});

it('lleva a la pantalla de inicio a quien ya tiene sesión', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/recuperar-contrasena')->assertRedirect(url('/'));
    $this->get('/restablecer-contrasena/abc')->assertRedirect(url('/'));
});

it('cierra las otras sesiones abiertas de la cuenta al restablecer la contraseña', function () {
    $usuario = User::factory()->create(['email' => 'ana@pmbok.local', 'password' => 'Antigua-123']);

    // Sesión abierta en otro dispositivo, con el hash de la contraseña antigua.
    $this->actingAs($usuario)->get('/')->assertOk();
    $sesionAntigua = session()->all();

    // Otra persona (la misma, desde el correo) restablece la contraseña.
    auth()->logout();
    $this->flushSession();
    $token = Password::broker()->createToken($usuario);
    $this->post('/restablecer-contrasena', ['token' => $token, 'email' => 'ana@pmbok.local', 'password' => 'Nueva-12345', 'password_confirmation' => 'Nueva-12345']);

    // El otro dispositivo vuelve con su sesión antigua: queda fuera.
    auth()->logout();
    $this->flushSession();
    $this->withSession($sesionAntigua)->actingAs($usuario->fresh())->get('/')->assertRedirect(route('login'));
    $this->assertGuest();
});
