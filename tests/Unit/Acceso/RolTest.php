<?php

use App\Models\Rol;

it('tiene los dos roles con sus valores persistidos', function () {
    expect(Rol::Superadmin->value)->toBe('superadmin')
        ->and(Rol::Administrador->value)->toBe('administrador')
        ->and(Rol::cases())->toHaveCount(2);
});

it('muestra el Administrador como gerente de proyecto en la interfaz', function () {
    expect(Rol::Superadmin->etiqueta())->toBe('Superadmin')
        ->and(Rol::Administrador->etiqueta())->toBe('Gerente de proyecto');
});

it('describe lo que puede hacer cada rol', function () {
    expect(Rol::Superadmin->descripcion())->toContain('usuarios')
        ->and(Rol::Administrador->descripcion())->toContain('asignados');
});
