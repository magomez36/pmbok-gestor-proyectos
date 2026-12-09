<?php

use App\Models\Rol;
use App\Models\User;
use App\Services\Demo\PasoGuia;

// Spec 012: cuándo un paso de la guía enlaza a su pantalla (data-model.md → "Guía de uso").

it('enlaza solo si nombra una ruta que existe y el rol puede abrirla', function () {
    $superadmin = new User(['rol' => Rol::Superadmin]);
    $gerente = new User(['rol' => Rol::Administrador]);

    expect((new PasoGuia('Sin enlace'))->urlPara($gerente))->toBeNull()
        ->and((new PasoGuia('Ruta inexistente', 'no.existe', 'Nada'))->urlPara($superadmin))->toBeNull()
        ->and((new PasoGuia('Usuarios', 'usuarios.index', 'Usuarios', true))->urlPara($gerente))->toBeNull()
        ->and((new PasoGuia('Usuarios', 'usuarios.index', 'Usuarios', true))->urlPara($superadmin))->toBe(route('usuarios.index'))
        ->and((new PasoGuia('Cuadro', 'cmi.index', 'Cuadro de mando'))->urlPara($gerente))->toBe(route('cmi.index'));
});
