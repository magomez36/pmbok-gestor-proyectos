<?php

use App\Models\User;
use App\Services\Acceso\Proyectos\AccesoProyectos;
use Tests\Feature\Acceso\Dobles\ProyectoDePrueba;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

const SOLO_LECTURA = 'Como Superadmin tienes acceso de solo lectura al contenido de los proyectos.';
const SOLO_SUPERADMIN = 'Solo el Superadmin puede cambiar los datos generales o el gerente de un proyecto.';

/**
 * Matriz de contracts/autorizacion-proyectos.md: [ver, gestionar, administrar].
 * Cada celda es 'permitido', 404 o [403, mensaje].
 */
dataset('matriz', [
    'Superadmin' => ['superadmin', 'asignado', ['permitido', [403, SOLO_LECTURA], 'permitido']],
    'Superadmin con proyecto sin gerente' => ['superadmin', 'sin gerente', ['permitido', [403, SOLO_LECTURA], 'permitido']],
    'gerente asignado' => ['gerente', 'asignado', ['permitido', 'permitido', [403, SOLO_SUPERADMIN]]],
    'gerente ajeno' => ['gerente', 'ajeno', [404, 404, 404]],
    'gerente con proyecto sin gerente' => ['gerente', 'sin gerente', [404, 404, 404]],
    'Superadmin desactivado' => ['superadmin desactivado', 'asignado', [404, 404, 404]],
    'gerente desactivado' => ['gerente desactivado', 'asignado', [404, 404, 404]],
]);

function usuarioDeLaMatriz(string $tipo): User
{
    return match ($tipo) {
        'superadmin' => User::factory()->superadmin()->create(),
        'gerente' => User::factory()->gerente()->create(),
        'superadmin desactivado' => User::factory()->superadmin()->desactivado()->create(),
        'gerente desactivado' => User::factory()->gerente()->desactivado()->create(),
    };
}

function proyectoDeLaMatriz(string $asignacion, User $usuario): ProyectoDePrueba
{
    $gerenteId = match ($asignacion) {
        'asignado' => (string) $usuario->getKey(),
        'ajeno' => (string) User::factory()->gerente()->create()->getKey(),
        'sin gerente' => null,
    };

    return ProyectoDePrueba::query()->create(['nombre' => 'Proyecto de prueba', 'gerente_id' => $gerenteId]);
}

it('aplica la matriz de acceso por proyecto', function (string $tipo, string $asignacion, array $esperado) {
    $usuario = usuarioDeLaMatriz($tipo);
    $proyecto = proyectoDeLaMatriz($asignacion, $usuario);
    $acceso = app(AccesoProyectos::class);

    foreach (['ver', 'gestionar', 'administrar'] as $indice => $accion) {
        $respuesta = $acceso->{$accion}($usuario, $proyecto);
        $celda = $esperado[$indice];

        if ($celda === 'permitido') {
            expect($respuesta->allowed())->toBeTrue("{$accion} debería estar permitido");
        } elseif ($celda === 404) {
            expect($respuesta->denied())->toBeTrue("{$accion} debería estar denegado")
                ->and($respuesta->status())->toBe(404);
        } else {
            expect($respuesta->denied())->toBeTrue("{$accion} debería estar denegado")
                ->and($respuesta->status())->toBeNull()
                ->and($respuesta->message())->toBe($celda[1]);
        }
    }
})->with('matriz');
