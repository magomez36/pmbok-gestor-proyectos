<?php

use App\Models\EntregableProyecto;
use App\Models\InformeCierre;
use App\Models\LeccionAprendida;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Acceso\Proyectos\AccesoProyectos;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Cierre\Soporte\Cierre;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 009, historia 6: aislamiento de las rutas del cierre de un proyecto (FR-017, FR-018, SC-005; R-8.1;
// contracts/rutas-http.md). El gerente ajeno recibe 404 (y queda en la bitácora); el Superadmin solo consulta.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Ejecucion::fijarHora();
    $this->gerente = User::factory()->gerente()->create();
    $this->otroGerente = User::factory()->gerente()->create();
    $this->superadmin = User::factory()->superadmin()->create();
    ['proyecto' => $this->proyecto] = Cierre::proyecto($this->gerente);
    $this->proyecto->forceFill(['nombre' => 'Portal secreto de becas'])->save();
    Cierre::entregableAceptado($this->proyecto);
    Cierre::leccion($this->proyecto);
});

/**
 * Las rutas del cierre de un proyecto: [método, nombre, datos, 'ver' o 'gestionar'].
 *
 * @return array<string, array{0: string, 1: string, 2: array<string, mixed>, 3: string}>
 */
function cierreRutas(): array
{
    return [
        'resumen' => ['GET', 'cierre.resumen', [], 'ver'],
        'aceptación' => ['GET', 'cierre.aceptacion.show', [], 'ver'],
        'registrar aceptación' => ['POST', 'cierre.aceptacion.store', Cierre::aceptacion(), 'gestionar'],
        'informe' => ['GET', 'cierre.informe.show', [], 'ver'],
        'editar informe' => ['GET', 'cierre.informe.edit', [], 'gestionar'],
        'guardar informe' => ['PUT', 'cierre.informe.update', Cierre::informe(), 'gestionar'],
        'aprobar informe' => ['POST', 'cierre.informe.aprobar', [], 'gestionar'],
        'reabrir informe' => ['DELETE', 'cierre.informe.reabrir', [], 'gestionar'],
        'lecciones' => ['GET', 'cierre.lecciones.index', [], 'ver'],
        'consolidar lecciones' => ['POST', 'cierre.lecciones.consolidar', [], 'gestionar'],
        'aprobación' => ['GET', 'cierre.aprobacion.show', [], 'ver'],
        'aprobar el cierre' => ['POST', 'cierre.aprobacion.store', Cierre::aprobacion(), 'gestionar'],
    ];
}

/** Estado de los datos que la 009 puede cambiar. */
function cierreEstado(): array
{
    return [
        InformeCierre::query()->get()->map->getAttributes()->all(),
        LeccionAprendida::query()->get(['consolidada'])->map->getAttributes()->all(),
        EntregableProyecto::query()->get(['clave', 'completado'])->map->getAttributes()->all(),
        Proyecto::query()->get(['estado', 'fase'])->map->getAttributes()->all(),
        RegistroAuditoria::query()->where('accion', 'like', 'cierre.%')->count(),
    ];
}

it('cubre todas las rutas del contrato', function () {
    $delArea = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn ($ruta) => str_starts_with((string) $ruta->getName(), 'cierre.') && $ruta->getName() !== 'cierre.biblioteca')
        ->map(fn ($ruta) => $ruta->getName())->sort()->values()->all();

    expect($delArea)->toBe(collect(cierreRutas())->pluck(1)->sort()->values()->all());
});

it('responde 404 a un gerente ajeno en todas las rutas, sin cambiar nada, y lo registra', function (string $metodo, string $ruta, array $datos) {
    $antes = cierreEstado();

    $this->actingAs($this->otroGerente)->call($metodo, route($ruta, $this->proyecto), $datos)
        ->assertNotFound()
        ->assertDontSee('Portal secreto de becas');

    $registro = RegistroAuditoria::query()->where('accion', 'acceso.denegado')->sole();
    expect($registro->actor_id)->toBe((string) $this->otroGerente->getKey())
        ->and(cierreEstado())->toEqual($antes);
})->with(cierreRutas());

it('el Superadmin consulta sin acciones y recibe 403 al intentar cambiar algo', function (string $metodo, string $ruta, array $datos, string $permiso) {
    $antes = cierreEstado();
    $respuesta = $this->actingAs($this->superadmin)->call($metodo, route($ruta, $this->proyecto), $datos);

    if ($permiso === 'ver') {
        $respuesta->assertOk()
            ->assertDontSee('Registrar la aceptación')
            ->assertDontSee('Consolidar las lecciones')
            ->assertDontSee('name="aprobado_por"', false)
            ->assertDontSee('Redactar el informe');
    } else {
        $respuesta->assertForbidden()->assertSee(AccesoProyectos::MENSAJE_SOLO_LECTURA);
        expect(RegistroAuditoria::query()->where('accion', 'acceso.denegado')->sole()->datos['codigo'])->toBe(403);
    }

    expect(cierreEstado())->toEqual($antes);
})->with(cierreRutas());

it('el gerente asignado puede usar todas las rutas (sin 403 ni 404)', function (string $metodo, string $ruta, array $datos) {
    $respuesta = $this->actingAs($this->gerente)->call($metodo, route($ruta, $this->proyecto), $datos);

    expect($respuesta->getStatusCode())->toBeIn([200, 302]);
    if ($respuesta->getStatusCode() === 200) {
        $respuesta->assertSee('aria-label="Ciclo de vida de', false);
    }
})->with(cierreRutas());

it('manda al login a quien no ha iniciado sesión', function (string $metodo, string $ruta, array $datos) {
    $this->call($metodo, route($ruta, $this->proyecto), $datos)->assertRedirect(route('login'));
})->with(cierreRutas());
