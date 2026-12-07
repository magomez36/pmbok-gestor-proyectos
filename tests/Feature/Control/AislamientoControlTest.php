<?php

use App\Models\Enums\EstadoProyecto;
use App\Models\LeccionAprendida;
use App\Models\LineaBase;
use App\Models\MedicionKpi;
use App\Models\RegistroAuditoria;
use App\Models\Riesgo;
use App\Models\SolicitudCambio;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Control\Soporte\Escenario;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 008: acceso por rol, registros de otro proyecto y proyecto cerrado (FR-016, FR-017, SC-004; research D-11).

/** @return array<string, array{string, string, string|null, bool}> nombre => [método, ruta, registro, modifica] */
function rutasDeControl(): array
{
    $rutas = [
        ['get', 'valor-ganado.show', null, false], ['post', 'valor-ganado.store', null, true],
        ['get', 'cambios.index', null, false], ['get', 'cambios.create', null, true], ['post', 'cambios.store', null, true],
        ['get', 'cambios.show', 'cambio', false], ['get', 'cambios.edit', 'cambio', true], ['put', 'cambios.update', 'cambio', true],
        ['get', 'cambios.analisis.edit', 'cambio', true], ['put', 'cambios.analisis.update', 'cambio', true],
        ['get', 'cambios.aprobar.create', 'cambio', true], ['post', 'cambios.aprobar.store', 'cambio', true],
        ['get', 'cambios.rechazar.create', 'cambio', true], ['post', 'cambios.rechazar.store', 'cambio', true],
        ['get', 'lineas-base.index', null, false], ['get', 'lineas-base.show', 'linea', false],
        ['get', 'riesgos.index', null, false], ['get', 'riesgos.seguimiento.create', 'riesgo', true], ['post', 'riesgos.seguimiento.store', 'riesgo', true],
        ['get', 'lecciones.index', null, false], ['get', 'lecciones.create', null, true], ['post', 'lecciones.store', null, true],
        ['get', 'lecciones.edit', 'leccion', true], ['put', 'lecciones.update', 'leccion', true],
    ];

    return array_combine(array_map(fn (array $r) => "{$r[0]} {$r[1]}", $rutas), $rutas);
}

/** Datos válidos para todos los formularios: así lo que se prueba es el acceso y no la validación. */
const DATOS_VALIDOS = [
    'corte' => '2026-02-01', 'titulo' => 'T', 'descripcion' => 'D', 'justificacion' => 'J', 'lineas' => ['cronograma'], 'alcance' => '', 'cronograma_dias' => '3',
    'costo' => '0', 'riesgos' => 'R', 'calidad' => 'C', 'comentario' => 'C', 'estado' => 'cerrado', 'nota' => 'N', 'categoria' => 'tecnica', 'es_positiva' => '1',
    'recomendacion' => 'R', 'dominios' => ['equipo'],
];

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->e = new Escenario;
    $this->registros = fn (Escenario $e) => [
        'cambio' => $e->solicitud(dias: 3)->id,
        'linea' => LineaBase::query()->where('proyecto_id', $e->proyecto->id)->firstOrFail()->id,
        'riesgo' => Riesgo::factory()->create(['proyecto_id' => $e->proyecto->id])->id,
        'leccion' => LeccionAprendida::factory()->create(['proyecto_id' => $e->proyecto->id])->id,
    ];
    $this->pedir = fn (User $usuario, string $metodo, string $ruta, ?string $id) => $this->actingAs($usuario)
        ->call($metodo, route("control.{$ruta}", array_filter([$this->e->proyecto, $id])), $metodo === 'get' ? [] : DATOS_VALIDOS);
    $this->huella = fn () => [SolicitudCambio::query()->get()->toArray(), Riesgo::query()->get()->toArray(), LeccionAprendida::query()->get()->toArray(), MedicionKpi::query()->count(), LineaBase::query()->count()];
});

it('responde según el rol', function (string $metodo, string $ruta, ?string $registro, bool $modifica) {
    $id = $registro === null ? null : ($this->registros)($this->e)[$registro];
    $antes = ($this->huella)();

    ($this->pedir)(User::factory()->gerente()->create(), $metodo, $ruta, $id)->assertNotFound();
    ($this->pedir)(User::factory()->superadmin()->create(), $metodo, $ruta, $id)->assertStatus($modifica ? 403 : 200);

    expect(($this->huella)())->toBe($antes)
        ->and(RegistroAuditoria::query()->where('accion', 'acceso.denegado')->count())->toBe($modifica ? 2 : 1);

    auth()->logout();
    $this->call($metodo, route("control.{$ruta}", array_filter([$this->e->proyecto, $id])))->assertRedirect(route('login'));
})->with(rutasDeControl());

it('no encuentra un registro de otro proyecto, aunque sea del mismo gerente', function (string $metodo, string $ruta, string $registro) {
    $otro = new Escenario;
    $otro->proyecto->update(['gerente_id' => (string) $this->e->gerente->getKey()]);

    ($this->pedir)($this->e->gerente, $metodo, $ruta, ($this->registros)($otro)[$registro])->assertNotFound();
})->with(array_map(fn (array $r) => array_slice($r, 0, 3), array_filter(rutasDeControl(), fn (array $r) => $r[2] !== null)));

it('no cambia nada en un proyecto cerrado, que se puede seguir consultando', function (string $metodo, string $ruta, ?string $registro, bool $modifica) {
    $id = $registro === null ? null : ($this->registros)($this->e)[$registro];
    $this->e->proyecto->forceFill(['estado' => EstadoProyecto::Cerrado, 'cerrado_en' => now()])->save();
    $antes = ($this->huella)();

    $respuesta = ($this->pedir)($this->e->gerente, $metodo, $ruta, $id);

    $modifica ? $respuesta->assertRedirect()->assertSessionHasErrors('proyecto') : $respuesta->assertOk();
    expect(($this->huella)())->toBe($antes);
})->with(rutasDeControl());

it('no muestra acciones al Superadmin ni en un proyecto cerrado', function () {
    $ids = ($this->registros)($this->e);
    $paginas = [['valor-ganado.show', null], ['cambios.index', null], ['cambios.show', $ids['cambio']], ['riesgos.index', null], ['lecciones.index', null]];
    $acciones = fn (User $usuario) => collect($paginas)->sum(fn (array $p) => preg_match_all(
        '/(method="POST"|\/(crear|editar|analisis|aprobar|rechazar)"|\/seguimiento">Registrar)/',
        str(($this->pedir)($usuario, 'get', ...$p)->assertOk()->getContent())->after('<main')->before('</main>')->value(),
    ));

    expect($acciones($this->e->gerente))->toBeGreaterThan(5)
        ->and($acciones(User::factory()->superadmin()->create()))->toBe(0);
    $this->e->proyecto->forceFill(['estado' => EstadoProyecto::Cerrado, 'cerrado_en' => now()])->save();
    expect($acciones($this->e->gerente))->toBe(0);
});
