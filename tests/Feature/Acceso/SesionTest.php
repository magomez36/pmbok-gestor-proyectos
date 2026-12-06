<?php

use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

beforeEach(fn () => RateLimiter::clear('ana@pmbok.local|127.0.0.1'));

it('muestra el formulario de inicio de sesión accesible y en español', function () {
    $html = $this->get('/iniciar-sesion')->assertOk()->getContent();

    expect($html)->toContain('lang="es"')
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('<label for="campo-email"')
        ->and($html)->toContain('<label for="campo-password"')
        ->and($html)->toContain('autocomplete="username"')
        ->and($html)->toContain('autocomplete="current-password"');
});

it('entra y vuelve a la página que se pedía', function () {
    User::factory()->create(['email' => 'ana@pmbok.local', 'password' => 'Secreta-123']);
    $this->withSession(['url.intended' => url('/usuarios')]);

    $this->post('/iniciar-sesion', ['email' => 'ana@pmbok.local', 'password' => 'Secreta-123'])
        ->assertRedirect(url('/usuarios'));

    $this->assertAuthenticated();
});

it('entra y va a la pantalla de inicio si no pedía otra página', function () {
    User::factory()->create(['email' => 'ana@pmbok.local', 'password' => 'Secreta-123']);

    $this->post('/iniciar-sesion', ['email' => 'ana@pmbok.local', 'password' => 'Secreta-123'])
        ->assertRedirect(url('/'));
});

it('vuelve con el correo conservado y el error en línea si falla', function () {
    $this->from('/iniciar-sesion')
        ->post('/iniciar-sesion', ['email' => 'ana@pmbok.local', 'password' => 'mal'])
        ->assertRedirect('/iniciar-sesion')
        ->assertSessionHasErrors(['email' => 'El correo o la contraseña no son correctos.'])
        ->assertSessionHasInput('email', 'ana@pmbok.local')
        ->assertSessionMissing('_old_input.password');

    $this->assertGuest();
});

it('valida en español los campos vacíos', function () {
    $this->post('/iniciar-sesion', [])->assertSessionHasErrors([
        'email' => 'El campo correo es obligatorio.',
        'password' => 'El campo contraseña es obligatorio.',
    ]);
});

it('lleva a la pantalla de inicio a quien ya tiene sesión', function () {
    $this->actingAs(User::factory()->create())->get('/iniciar-sesion')->assertRedirect(url('/'));
});

it('cierra la sesión, avisa y lo registra', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)->post('/cerrar-sesion')
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Has cerrado la sesión.');

    $this->assertGuest();
    $registro = RegistroAuditoria::query()->where('accion', 'acceso.sesion.cerrada')->firstOrFail();
    expect($registro->datos)->toBe(['motivo' => 'usuario'])
        ->and($registro->actor_id)->toBe((string) $usuario->getKey());
});

it('cierra la sesión aunque la auditoría falle y deja el error en el log', function () {
    Log::spy();
    RegistroAuditoria::creating(fn () => throw new RuntimeException('MongoDB no responde'));

    $this->actingAs(User::factory()->create())->post('/cerrar-sesion')->assertRedirect(route('login'));

    $this->assertGuest();
    Log::shouldHaveReceived('error')->once();
});

it('no permite cerrar sesión con GET', function () {
    $this->actingAs(User::factory()->create())->get('/cerrar-sesion')->assertStatus(405);
});

it('mantiene la caducidad de la sesión en 120 minutos', function () {
    expect(config('session.lifetime'))->toBe(120);
});
