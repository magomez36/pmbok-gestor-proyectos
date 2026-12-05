<?php

use App\Models\User;
use App\Services\Acceso\Auditoria\Cambio;
use App\Services\Acceso\Auditoria\Cambios;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

it('calcula los cambios de un modelo recién guardado, sin updated_at', function () {
    $usuario = User::factory()->create(['name' => 'Ana', 'email' => 'ana@pmbok.local']);

    $usuario->update(['name' => 'Ana Torres', 'rol' => 'superadmin']);

    expect(Cambios::delModelo($usuario))->toEqual([
        new Cambio('name', 'Ana', 'Ana Torres'),
        new Cambio('rol', 'administrador', 'superadmin'),
    ]);
});
