<?php

use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

beforeEach(function () {
    Route::middleware(['web', 'interno'])->get('/_prueba/interna', fn () => 'contenido interno');
});

it('lleva al visitante al inicio de sesión y recuerda la página que pedía', function () {
    $this->get('/_prueba/interna')->assertRedirect(route('login'));

    expect(session('url.intended'))->toEndWith('/_prueba/interna');
});

it('deja pasar a un usuario activo', function () {
    $this->actingAs(User::factory()->create())
        ->get('/_prueba/interna')
        ->assertOk()
        ->assertSee('contenido interno');
});

it('cierra la sesión de un usuario desactivado en su siguiente petición y lo registra', function () {
    $usuario = User::factory()->create();
    $this->actingAs($usuario);
    $usuario->update(['activo' => false]);

    $this->get('/_prueba/interna')
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', fn (string $aviso) => str_contains($aviso, 'desactivada'));

    $this->assertGuest();
    $registro = RegistroAuditoria::query()->where('accion', 'acceso.sesion.cerrada')->firstOrFail();
    expect($registro->datos)->toBe(['motivo' => 'cuenta_desactivada'])
        ->and($registro->elemento_id)->toBe((string) $usuario->getKey());
});
