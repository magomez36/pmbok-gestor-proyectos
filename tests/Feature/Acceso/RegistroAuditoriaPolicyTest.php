<?php

use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

it('deja consultar la bitácora solo al Superadmin activo', function (string $tipo, bool $esperado) {
    $usuario = match ($tipo) {
        'superadmin' => User::factory()->superadmin()->create(),
        'gerente' => User::factory()->gerente()->create(),
        'superadmin desactivado' => User::factory()->superadmin()->desactivado()->create(),
    };
    $registro = RegistroAuditoria::factory()->create();

    expect(Gate::forUser($usuario)->allows('viewAny', RegistroAuditoria::class))->toBe($esperado)
        ->and(Gate::forUser($usuario)->allows('view', $registro))->toBe($esperado);
})->with([
    ['superadmin', true],
    ['gerente', false],
    ['superadmin desactivado', false],
]);

it('no deja modificar ni borrar entradas a nadie, ni al Superadmin', function () {
    $superadmin = User::factory()->superadmin()->create();
    $registro = RegistroAuditoria::factory()->create();

    expect(Gate::forUser($superadmin)->allows('update', $registro))->toBeFalse()
        ->and(Gate::forUser($superadmin)->allows('delete', $registro))->toBeFalse();
});
