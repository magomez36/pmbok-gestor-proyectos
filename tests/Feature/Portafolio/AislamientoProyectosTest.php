<?php

use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 2: criterio de aceptación R-8.1 sobre el modelo real. Un gerente no puede ver ni
// modificar proyectos que no tiene asignados (FR-007 a FR-010, SC-003; contracts/rutas-http.md). Cada
// historia que añade rutas con {proyecto} las añade a RUTAS_DE_PROYECTO.

beforeEach(function () {
    $this->seed([UsuariosDePruebaSeeder::class, CatalogoInicialSeeder::class, ProyectosDemostracionSeeder::class]);
    $this->gerente1 = User::query()->where('email', 'gerente1@pmbok.local')->firstOrFail();
    $this->superadmin = User::query()->where('email', 'pmo@pmbok.local')->firstOrFail();
    // PRY-002 es de gerente2: ajeno para gerente1.
    $this->ajeno = Proyecto::query()->where('codigo', 'PRY-002')->firstOrFail();
    $this->propio = Proyecto::query()->where('codigo', 'PRY-001')->firstOrFail();
});

/**
 * Rutas que reciben un proyecto: [método, nombre, datos, habilidad que exigen].
 *
 * @return array<string, array{0: string, 1: string, 2: array<string, mixed>, 3: string}>
 */
function portafolioRutasDeProyecto(): array
{
    $edicion = ['nombre' => 'Cambiado por otro', 'descripcion' => '', 'gerente_id' => '0123456789abcdef01234567', 'estado' => 'en_pausa'];

    return [
        'ver el detalle' => ['GET', 'proyectos.show', [], 'view'],
        'formulario de edición' => ['GET', 'proyectos.edit', [], 'administrar'],
        'guardar la edición' => ['PUT', 'proyectos.update', $edicion, 'administrar'],
        'formulario del paso de fase' => ['GET', 'proyectos.fase.avanzar.formulario', [], 'cambiarFase'],
        'pasar de fase' => ['POST', 'proyectos.fase.avanzar', ['fase' => 'inicio', 'fecha_aprobacion' => '2026-01-01', 'aprobado_por' => 'X', 'rol_aprobador' => 'Y', 'comentario' => 'Z'], 'cambiarFase'],
        'confirmar el retroceso' => ['GET', 'proyectos.fase.retroceder.confirmar', [], 'cambiarFase'],
        'retroceder de fase' => ['POST', 'proyectos.fase.retroceder', ['fase' => 'inicio', 'motivo' => 'X'], 'cambiarFase'],
        'formulario para completar un entregable' => ['GET', 'proyectos.entregables.completar.formulario', [], 'gestionarEntregables'],
        'completar un entregable' => ['POST', 'proyectos.entregables.completar', ['comentario' => 'X'], 'gestionarEntregables'],
        'formulario para reabrir un entregable' => ['GET', 'proyectos.entregables.reabrir.formulario', [], 'gestionarEntregables'],
        'reabrir un entregable' => ['POST', 'proyectos.entregables.reabrir', ['comentario' => 'X'], 'gestionarEntregables'],
    ];
}

/** URL de una ruta de proyecto; las de entregables llevan además la clave de uno manual. */
function portafolioUrlDeProyecto(string $ruta, Proyecto $proyecto): string
{
    return str_contains($ruta, '.entregables.')
        ? route($ruta, [$proyecto, 'personalizado.manual'])
        : route($ruta, $proyecto);
}

it('responde 404 a un gerente en cualquier ruta de un proyecto ajeno y lo registra', function (string $metodo, string $ruta, array $datos) {
    $antes = $this->ajeno->fresh()->getAttributes();

    $this->actingAs($this->gerente1)->call($metodo, portafolioUrlDeProyecto($ruta, $this->ajeno), [...$datos, '_token' => csrf_token()])
        ->assertNotFound()
        ->assertDontSee($this->ajeno->nombre);

    $registro = RegistroAuditoria::query()->where('accion', 'acceso.denegado')->sole();
    expect($registro->actor_id)->toBe((string) $this->gerente1->getKey())
        ->and($registro->datos['codigo'])->toBe(404)
        ->and($this->ajeno->fresh()->getAttributes())->toEqual($antes);
})->with(portafolioRutasDeProyecto());

it('deja al gerente ver y gestionar su proyecto pero no administrarlo', function (string $metodo, string $ruta, array $datos, string $habilidad) {
    $respuesta = $this->actingAs($this->gerente1)->call($metodo, portafolioUrlDeProyecto($ruta, $this->propio), $datos);

    // Gestionar no da 403 ni 404: la respuesta es la de las reglas del ciclo de vida (PRY-001 no puede avanzar ni
    // retroceder, y el entregable manual de la URL no existe).
    match (true) {
        $habilidad === 'administrar' => $respuesta->assertForbidden(),
        in_array($habilidad, ['cambiarFase', 'gestionarEntregables'], true) => $respuesta->assertRedirect(),
        default => $respuesta->assertOk(),
    };
})->with(portafolioRutasDeProyecto());

it('deja al Superadmin ver y administrar cualquier proyecto, y le responde 403 al gestionar su contenido', function (string $metodo, string $ruta, array $datos, string $habilidad) {
    $datos = $ruta === 'proyectos.update' ? [...$datos, 'gerente_id' => $this->ajeno->gerente_id] : $datos;
    $respuesta = $this->actingAs($this->superadmin)->call($metodo, portafolioUrlDeProyecto($ruta, $this->ajeno), $datos);

    match ($habilidad) {
        'view', 'administrar' => $metodo === 'GET' ? $respuesta->assertOk() : $respuesta->assertRedirect(),
        default => $respuesta->assertForbidden()->assertSee('Como Superadmin tienes acceso de solo lectura al contenido de los proyectos.'),
    };
})->with(portafolioRutasDeProyecto());

it('ninguna ruta del área queda fuera del test de aislamiento', function () {
    // Solo las rutas del área Portafolio: las specs 004-009 prueban el aislamiento de las suyas en su área.
    $conProyecto = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn ($ruta) => in_array('proyecto', $ruta->parameterNames(), true)
            && str_starts_with((string) $ruta->getControllerClass(), 'App\\Http\\Controllers\\Portafolio\\'))
        ->map(fn ($ruta) => $ruta->getName())
        ->sort()->values()->all();

    expect($conProyecto)->toBe(collect(portafolioRutasDeProyecto())->pluck(1)->sort()->values()->all());
});
