<?php

use App\Models\ActaConstitucion;
use App\Models\Interesado;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Acceso\Proyectos\AccesoProyectos;
use App\Services\Inicio\ActaConstitucionService;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Inicio\Soporte\Inicio;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 004, historia 5: aislamiento de las 17 rutas de la fase de Inicio (FR-016, SC-004; R-8.1;
// contracts/rutas-http.md; research D-06). El gerente ajeno recibe 404 (y queda en la bitácora); el
// Superadmin (PMO) solo consulta: no crea, edita, aprueba, retira ni elimina.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->otroGerente = User::factory()->gerente()->create();
    $this->superadmin = User::factory()->superadmin()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create(['codigo' => 'PRY-100', 'nombre' => 'Portal secreto de admisiones']);

    Auth::login($this->gerente);
    $this->acta = app(ActaConstitucionService::class)->crear($this->proyecto, Inicio::datosDeActa());
    Auth::logout();
    $this->interesado = Interesado::factory()->create(['proyecto_id' => $this->proyecto->id, 'nombre' => 'Marta Ríos']);
});

/**
 * Las 17 rutas de la 004: [método, nombre, datos, 'ver' o 'gestionar'].
 *
 * @return array<string, array{0: string, 1: string, 2: array<string, mixed>, 3: string}>
 */
function inicioRutas(): array
{
    return [
        'ficha del acta' => ['GET', 'inicio.acta.show', [], 'ver'],
        'formulario del acta' => ['GET', 'inicio.acta.create', [], 'gestionar'],
        'crear el acta' => ['POST', 'inicio.acta.store', Inicio::formularioDeActa(), 'gestionar'],
        'editar el acta' => ['GET', 'inicio.acta.edit', [], 'gestionar'],
        'guardar el acta' => ['PUT', 'inicio.acta.update', Inicio::formularioDeActa(['presupuesto' => '1']), 'gestionar'],
        'formulario de la aprobación' => ['GET', 'inicio.acta.aprobacion.create', [], 'gestionar'],
        'aprobar el acta' => ['POST', 'inicio.acta.aprobacion.store', ['fecha_aprobacion' => '2026-11-30', 'comentario' => 'X'], 'gestionar'],
        'confirmar la retirada' => ['GET', 'inicio.acta.aprobacion.confirmar-retirada', [], 'gestionar'],
        'retirar la aprobación' => ['POST', 'inicio.acta.aprobacion.retirar', [], 'gestionar'],
        'registro de interesados' => ['GET', 'inicio.interesados.index', [], 'ver'],
        'formulario del interesado' => ['GET', 'inicio.interesados.create', [], 'gestionar'],
        'crear un interesado' => ['POST', 'inicio.interesados.store', Inicio::formularioDeInteresado(), 'gestionar'],
        'ficha del interesado' => ['GET', 'inicio.interesados.show', [], 'ver'],
        'editar el interesado' => ['GET', 'inicio.interesados.edit', [], 'gestionar'],
        'guardar el interesado' => ['PUT', 'inicio.interesados.update', Inicio::formularioDeInteresado(['poder' => '1']), 'gestionar'],
        'confirmar la eliminación' => ['GET', 'inicio.interesados.confirmar-eliminacion', [], 'gestionar'],
        'eliminar el interesado' => ['DELETE', 'inicio.interesados.destroy', [], 'gestionar'],
    ];
}

function inicioUrl(string $ruta, Proyecto $proyecto, ?Interesado $interesado): string
{
    return in_array('interesado', app('router')->getRoutes()->getByName($ruta)->parameterNames(), true)
        ? route($ruta, [$proyecto, $interesado?->id])
        : route($ruta, $proyecto);
}

/** Foto de todo lo que la 004 puede cambiar, para comprobar que no cambió nada. */
function inicioEstado(): array
{
    return [
        ActaConstitucion::query()->get()->map->getAttributes()->all(),
        Interesado::query()->get()->map->getAttributes()->all(),
        Inicio::accionesRegistradas(),
    ];
}

it('responde 404 a un gerente ajeno en todas las rutas, de lectura y escritura, sin cambiar nada y lo registra', function (string $metodo, string $ruta, array $datos) {
    $antes = inicioEstado();

    $this->actingAs($this->otroGerente)->call($metodo, inicioUrl($ruta, $this->proyecto, $this->interesado), $datos)
        ->assertNotFound()
        ->assertDontSee('Portal secreto de admisiones');

    $registro = RegistroAuditoria::query()->where('accion', 'acceso.denegado')->sole();
    expect($registro->actor_id)->toBe((string) $this->otroGerente->getKey())
        ->and($registro->datos['codigo'])->toBe(404)
        ->and(ActaConstitucion::query()->get()->map->getAttributes()->all())->toEqual($antes[0])
        ->and(Interesado::query()->get()->map->getAttributes()->all())->toEqual($antes[1]);
})->with(inicioRutas());

it('el Superadmin consulta sin acciones y recibe 403 con el mensaje de solo lectura al intentar cambiar algo', function (string $metodo, string $ruta, array $datos, string $permiso) {
    $antes = inicioEstado();
    $respuesta = $this->actingAs($this->superadmin)->call($metodo, inicioUrl($ruta, $this->proyecto, $this->interesado), $datos);

    if ($permiso === 'ver') {
        $respuesta->assertOk()
            ->assertDontSee('Editar el acta')
            ->assertDontSee('Registrar la aprobación')
            ->assertDontSee('Registrar interesado')
            ->assertDontSee('Editar el interesado')
            ->assertDontSee('Eliminar el interesado');
    } else {
        $respuesta->assertForbidden()->assertSee(AccesoProyectos::MENSAJE_SOLO_LECTURA);
    }

    expect(ActaConstitucion::query()->get()->map->getAttributes()->all())->toEqual($antes[0])
        ->and(Interesado::query()->get()->map->getAttributes()->all())->toEqual($antes[1]);
})->with(inicioRutas());

it('el Superadmin tampoco puede aprobar, retirar la aprobación ni eliminar sobre un acta aprobada', function () {
    Auth::login($this->gerente);
    app(ActaConstitucionService::class)->aprobar($this->acta, '2026-11-30', 'Comité.');
    Auth::logout();

    $this->actingAs($this->superadmin);
    $this->get(route('inicio.acta.aprobacion.confirmar-retirada', $this->proyecto))->assertForbidden();
    $this->post(route('inicio.acta.aprobacion.retirar', $this->proyecto))->assertForbidden();
    $this->get(route('inicio.acta.show', $this->proyecto))->assertOk()->assertSee('Aprobada')->assertDontSee('Retirar la aprobación');

    expect(ActaConstitucion::query()->sole()->estado->value)->toBe('aprobada');
});

it('el gerente asignado puede usar todas las rutas (sin 403 ni 404)', function (string $metodo, string $ruta, array $datos) {
    $respuesta = $this->actingAs($this->gerente)->call($metodo, inicioUrl($ruta, $this->proyecto, $this->interesado), $datos);

    expect($respuesta->getStatusCode())->toBeIn([200, 302]);
})->with(inicioRutas());

it('manda al login a quien no ha iniciado sesión', function (string $metodo, string $ruta, array $datos) {
    $this->call($metodo, inicioUrl($ruta, $this->proyecto, $this->interesado), $datos)->assertRedirect(route('login'));
})->with(inicioRutas());

it('responde 404 a un interesado de otro proyecto, aunque los dos sean del mismo gerente', function (string $metodo, string $ruta, array $datos) {
    $otroProyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
    $ajeno = Interesado::factory()->create(['proyecto_id' => $otroProyecto->id, 'poder' => 5]);

    $this->actingAs($this->gerente)->call($metodo, route($ruta, [$this->proyecto, $ajeno->id]), $datos)->assertNotFound();

    expect($ajeno->fresh())->not->toBeNull()->and($ajeno->fresh()->poder)->toBe(5);
})->with(collect(inicioRutas())->filter(fn ($r) => str_starts_with($r[1], 'inicio.interesados.') && ! in_array($r[1], ['inicio.interesados.index', 'inicio.interesados.create', 'inicio.interesados.store'], true))->all());

it('ninguna ruta de la 004 queda fuera del test de aislamiento', function () {
    $rutas = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn ($ruta) => str_starts_with((string) $ruta->getControllerClass(), 'App\\Http\\Controllers\\Inicio\\'))
        ->each(fn ($ruta) => expect($ruta->gatherMiddleware())->toContain('interno'))
        ->map(fn ($ruta) => $ruta->getName())->sort()->values()->all();

    expect($rutas)->toBe(collect(inicioRutas())->pluck(1)->sort()->values()->all())
        ->and($rutas)->toHaveCount(17);
});
