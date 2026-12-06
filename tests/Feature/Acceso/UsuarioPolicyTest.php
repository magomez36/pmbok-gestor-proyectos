<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

dataset('habilidades', [
    'viewAny' => ['viewAny', false],
    'create' => ['create', false],
    'update' => ['update', true],
    'cambiarRol' => ['cambiarRol', true],
    'desactivar' => ['desactivar', true],
    'reactivar' => ['reactivar', true],
    'reenviarEnlace' => ['reenviarEnlace', true],
]);

function argumentosDe(string $habilidad, bool $sobreUsuario): array
{
    return $sobreUsuario ? [User::factory()->create()] : [User::class];
}

it('permite cada acción al Superadmin activo', function (string $habilidad, bool $sobreUsuario) {
    expect(Gate::forUser(User::factory()->superadmin()->create())->allows($habilidad, argumentosDe($habilidad, $sobreUsuario)))->toBeTrue();
})->with('habilidades');

it('niega cada acción al gerente', function (string $habilidad, bool $sobreUsuario) {
    expect(Gate::forUser(User::factory()->gerente()->create())->allows($habilidad, argumentosDe($habilidad, $sobreUsuario)))->toBeFalse();
})->with('habilidades');

it('niega cada acción al Superadmin desactivado', function (string $habilidad, bool $sobreUsuario) {
    expect(Gate::forUser(User::factory()->superadmin()->desactivado()->create())->allows($habilidad, argumentosDe($habilidad, $sobreUsuario)))->toBeFalse();
})->with('habilidades');

it('no deja a un Superadmin desactivarse a sí mismo', function () {
    $superadmin = User::factory()->superadmin()->create();

    $respuesta = Gate::forUser($superadmin)->inspect('desactivar', $superadmin);

    expect($respuesta->denied())->toBeTrue()
        ->and($respuesta->message())->toBe('No puedes desactivar tu propia cuenta.');
});
