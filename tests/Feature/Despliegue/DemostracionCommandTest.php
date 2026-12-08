<?php

use App\Models\User;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Log;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 011: tabla de `despliegue:demostracion` en contracts/comandos.md.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Log::spy();
});

it('termina con 0 y lo indica si la demostración está desactivada', function () {
    config(['despliegue.demostracion.habilitada' => false]);

    $this->artisan('despliegue:demostracion')
        ->expectsOutputToContain('Demostración desactivada')
        ->assertExitCode(0);

    Log::shouldHaveReceived('info')->with('Demostración desactivada')->once();
});

it('termina con 0 y avisa si la contraseña no es válida', function (?string $contrasena, string $mensaje) {
    config(['despliegue.demostracion.habilitada' => true, 'despliegue.demostracion.contrasena' => $contrasena]);

    $this->artisan('despliegue:demostracion')
        ->expectsOutputToContain($mensaje)
        ->assertExitCode(0);

    Log::shouldHaveReceived('warning')->with($mensaje)->once();
    expect(User::query()->count())->toBe(0);
})->with([
    'corta' => ['corta', 'DEMO_CONTRASENA falta o es demasiado corta (mínimo 12)'],
    'pública' => [UsuariosDePruebaSeeder::CONTRASENA, 'DEMO_CONTRASENA no puede ser la contraseña pública del entorno local'],
]);

it('crea los datos, termina con 0 y resume lo hecho', function () {
    config(['despliegue.demostracion.habilitada' => true, 'despliegue.demostracion.contrasena' => 'demostracion-segura-2026']);

    $this->artisan('despliegue:demostracion')
        ->expectsOutputToContain('usuarios creados: 4, reparados: 0; proyectos creados: 5')
        ->assertExitCode(0);

    Log::shouldHaveReceived('info')->with('Demostración preparada: usuarios creados: 4, reparados: 0; proyectos creados: 5')->once();
});

it('termina con 1 y registra el error si la base de datos falla', function () {
    config(['despliegue.demostracion.habilitada' => true, 'despliegue.demostracion.contrasena' => 'demostracion-segura-2026']);
    // Simula que MongoDB falla al escribir el primer usuario.
    User::creating(fn () => throw new RuntimeException('No se pudo conectar con MongoDB'));

    $this->artisan('despliegue:demostracion')
        ->expectsOutputToContain('No se pudieron preparar los datos de demostración')
        ->assertExitCode(1);

    Log::shouldHaveReceived('error')
        ->withArgs(fn (string $mensaje, array $contexto) => str_contains($mensaje, 'demostración') && $contexto['exception'] instanceof RuntimeException)
        ->once();
    expect(User::query()->count())->toBe(0);
});
