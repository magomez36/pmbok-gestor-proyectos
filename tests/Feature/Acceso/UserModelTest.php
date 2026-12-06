<?php

use App\Models\Rol;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

it('guarda el correo en minúsculas y sin espacios', function () {
    $usuario = User::factory()->create(['email' => '  Ana.Torres@PMBOK.local ']);

    expect($usuario->fresh()->email)->toBe('ana.torres@pmbok.local')
        ->and(User::normalizarCorreo(' X@Y.COM '))->toBe('x@y.com');
});

it('guarda la contraseña con hash y la oculta al serializar', function () {
    $usuario = User::factory()->create(['password' => 'Secreta2026']);

    expect($usuario->fresh()->password)->not->toBe('Secreta2026')
        ->and(Hash::check('Secreta2026', $usuario->fresh()->password))->toBeTrue()
        ->and($usuario->toArray())->not->toHaveKey('password')
        ->and($usuario->toArray())->not->toHaveKey('remember_token');
});

it('permite un usuario sin contraseña hasta que la establece', function () {
    $usuario = User::factory()->sinContrasena()->create();

    expect($usuario->fresh()->password)->toBeNull();
});

it('convierte el rol en el enum y el estado en booleano', function () {
    $usuario = User::factory()->superadmin()->create()->fresh();

    expect($usuario->rol)->toBe(Rol::Superadmin)
        ->and($usuario->activo)->toBeTrue();
});

it('es activo y gerente por defecto en la factory', function () {
    $usuario = User::factory()->create()->fresh();

    expect($usuario->rol)->toBe(Rol::Administrador)
        ->and($usuario->activo)->toBeTrue()
        ->and($usuario->esGerente())->toBeTrue()
        ->and($usuario->esSuperadmin())->toBeFalse();
});

it('solo cuenta como Superadmin o gerente si está activo', function () {
    $superadmin = User::factory()->superadmin()->desactivado()->create();
    $gerente = User::factory()->gerente()->desactivado()->create();

    expect($superadmin->esSuperadmin())->toBeFalse()
        ->and($gerente->esGerente())->toBeFalse()
        ->and($superadmin->desactivado_en)->not->toBeNull();
});

it('vacía las colecciones entre tests, incluidas las creadas después del primero', function () {
    expect(User::query()->count())->toBe(0);
});
