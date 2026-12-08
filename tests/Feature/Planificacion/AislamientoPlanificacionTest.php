<?php

use App\Models\Actividad;
use App\Models\Comunicacion;
use App\Models\ElementoAlcance;
use App\Models\Enums\Fase;
use App\Models\LineaBase;
use App\Models\MiembroEquipo;
use App\Models\PartidaPresupuesto;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\Riesgo;
use App\Models\User;
use App\Services\Acceso\Proyectos\AccesoProyectos;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 10: aislamiento de las 50 rutas de la planificación (FR-029, SC-005; R-8.1; contracts/rutas-http.md;
// research D-06). El gerente ajeno recibe 404 (y queda en la bitácora); el Superadmin (PMO) solo consulta.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->otroGerente = User::factory()->gerente()->create();
    $this->superadmin = User::factory()->superadmin()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create(['codigo' => 'PRY-612', 'nombre' => 'Portal secreto de becas']);
    $this->partes = Planificacion::completa($this->proyecto);
});

/**
 * Las 50 rutas de la 006: [método, nombre, datos, 'ver' o 'gestionar'].
 *
 * @return array<string, array{0: string, 1: string, 2: array<string, mixed>, 3: string}>
 */
function planificacionRutas(): array
{
    $rutas = [
        'resumen' => ['GET', 'planificacion.resumen', [], 'ver'],
        'enfoque' => ['GET', 'planificacion.enfoque.edit', [], 'ver'],
        'guardar el enfoque' => ['PUT', 'planificacion.enfoque.update', ['enfoque' => 'agil', 'justificacion_enfoque' => 'x'], 'gestionar'],
        'matriz RACI' => ['GET', 'planificacion.raci.index', [], 'ver'],
        'editar roles RACI' => ['GET', 'planificacion.raci.edit', [], 'gestionar'],
        'guardar roles RACI' => ['PUT', 'planificacion.raci.update', ['roles' => []], 'gestionar'],
        'criterios' => ['GET', 'planificacion.criterios.index', [], 'ver'],
        'formulario de criterio' => ['GET', 'planificacion.criterios.create', [], 'gestionar'],
        'añadir criterio' => ['POST', 'planificacion.criterios.store', ['descripcion' => 'a', 'metrica' => 'b', 'objetivo' => 'c'], 'gestionar'],
        'editar criterio' => ['GET', 'planificacion.criterios.edit', [], 'gestionar'],
        'guardar criterio' => ['PUT', 'planificacion.criterios.update', ['descripcion' => 'a', 'metrica' => 'b', 'objetivo' => 'c', 'original' => 'x'], 'gestionar'],
        'eliminar criterio' => ['DELETE', 'planificacion.criterios.destroy', [], 'gestionar'],
        'aprobación' => ['GET', 'planificacion.aprobacion.create', [], 'gestionar'],
        'aprobar' => ['POST', 'planificacion.aprobacion.store', [], 'gestionar'],
    ];

    $formularios = [
        'equipo' => Planificacion::formularioDeMiembro(),
        'alcance' => Planificacion::formularioDeElemento(['codigo' => '7']),
        'cronograma' => Planificacion::formularioDeActividad(),
        'presupuesto' => Planificacion::formularioDePartida(),
        'riesgos' => ['descripcion' => 'x', 'tipo' => 'tecnico', 'probabilidad' => '1', 'impacto' => '1', 'estrategia' => 'aceptar', 'plan_respuesta' => 'x', 'responsable_miembro_id' => 'x'],
        'comunicaciones' => ['informacion' => 'x', 'interesado_ids' => ['x'], 'metodo' => 'x', 'frecuencia' => 'x', 'formato' => 'x'],
    ];

    foreach ($formularios as $recurso => $datos) {
        $rutas += [
            "{$recurso}: lista" => ['GET', "planificacion.{$recurso}.index", [], 'ver'],
            "{$recurso}: formulario" => ['GET', "planificacion.{$recurso}.create", [], 'gestionar'],
            "{$recurso}: crear" => ['POST', "planificacion.{$recurso}.store", $datos, 'gestionar'],
            "{$recurso}: editar" => ['GET', "planificacion.{$recurso}.edit", [], 'gestionar'],
            "{$recurso}: guardar" => ['PUT', "planificacion.{$recurso}.update", $datos, 'gestionar'],
            "{$recurso}: eliminar" => ['DELETE', "planificacion.{$recurso}.destroy", [], 'gestionar'],
        ];
    }

    return $rutas;
}

/** @param  array<string, mixed>  $partes */
function planificacionUrl(string $ruta, Proyecto $proyecto, array $partes): string
{
    $valores = [
        'miembro' => $partes['miembros'][1]->id,
        'elemento' => $partes['raiz']->id,
        'actividad' => $partes['actividades'][2]->id,
        'partida' => PartidaPresupuesto::query()->where('proyecto_id', $proyecto->id)->first()?->id,
        'riesgo' => Riesgo::query()->where('proyecto_id', $proyecto->id)->first()?->id,
        'comunicacion' => Comunicacion::query()->where('proyecto_id', $proyecto->id)->first()?->id,
        'tipo' => 'calidad',
        'indice' => 0,
    ];
    $parametros = ['proyecto' => $proyecto];
    foreach (app('router')->getRoutes()->getByName($ruta)->parameterNames() as $nombre) {
        if ($nombre !== 'proyecto') {
            $parametros[$nombre] = $valores[$nombre];
        }
    }

    return route($ruta, $parametros);
}

/** Foto de todo lo que la 006 puede cambiar. */
function planificacionEstado(): array
{
    return [
        PlanProyecto::query()->get()->map->getAttributes()->all(),
        MiembroEquipo::query()->count(), ElementoAlcance::query()->count(), Actividad::query()->count(),
        PartidaPresupuesto::query()->count(), Riesgo::query()->count(), Comunicacion::query()->count(), LineaBase::query()->count(),
        RegistroAuditoria::query()->where('accion', 'like', 'planificacion.%')->count(),
    ];
}

it('cubre las 50 rutas del contrato', function () {
    $delArea = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn ($ruta) => str_starts_with((string) $ruta->getName(), 'planificacion.'))
        ->map(fn ($ruta) => $ruta->getName())->sort()->values()->all();

    expect($delArea)->toHaveCount(50)
        ->and($delArea)->toBe(collect(planificacionRutas())->pluck(1)->sort()->values()->all());
});

it('responde 404 a un gerente ajeno en todas las rutas, sin cambiar nada, y lo registra', function (string $metodo, string $ruta, array $datos) {
    $antes = planificacionEstado();

    $this->actingAs($this->otroGerente)->call($metodo, planificacionUrl($ruta, $this->proyecto, $this->partes), $datos)
        ->assertNotFound()
        ->assertDontSee('Portal secreto de becas');

    $registro = RegistroAuditoria::query()->where('accion', 'acceso.denegado')->sole();
    expect($registro->actor_id)->toBe((string) $this->otroGerente->getKey())
        ->and(planificacionEstado())->toEqual($antes);
})->with(planificacionRutas());

it('el Superadmin consulta sin acciones y recibe 403 con el mensaje de solo lectura al intentar cambiar algo', function (string $metodo, string $ruta, array $datos, string $permiso) {
    $antes = planificacionEstado();
    $respuesta = $this->actingAs($this->superadmin)->call($metodo, planificacionUrl($ruta, $this->proyecto, $this->partes), $datos);

    if ($permiso === 'ver') {
        $respuesta->assertOk()
            ->assertDontSee('>Editar<', false)
            ->assertDontSee('Registrar un ', false)
            ->assertDontSee('Revisar y aprobar la planificación')
            ->assertDontSee('Guardar el enfoque');
    } else {
        $respuesta->assertForbidden()->assertSee(AccesoProyectos::MENSAJE_SOLO_LECTURA);

        $registro = RegistroAuditoria::query()->where('accion', 'acceso.denegado')->sole();
        expect($registro->actor_id)->toBe((string) $this->superadmin->getKey())
            ->and($registro->datos['codigo'])->toBe(403);
    }

    expect(planificacionEstado())->toEqual($antes);
})->with(planificacionRutas());

it('el gerente asignado puede usar todas las rutas (sin 403 ni 404)', function (string $metodo, string $ruta, array $datos) {
    $respuesta = $this->actingAs($this->gerente)->call($metodo, planificacionUrl($ruta, $this->proyecto, $this->partes), $datos);

    expect($respuesta->getStatusCode())->toBeIn([200, 302]);

    // Toda pantalla de la planificación muestra el indicador del ciclo de vida (FR-030).
    if ($respuesta->getStatusCode() === 200) {
        $respuesta->assertSee('aria-label="Ciclo de vida de', false);
    }
})->with(planificacionRutas());

it('manda al login a quien no ha iniciado sesión', function (string $metodo, string $ruta, array $datos) {
    $this->call($metodo, planificacionUrl($ruta, $this->proyecto, $this->partes), $datos)->assertRedirect(route('login'));
})->with(planificacionRutas());

it('responde 404 a un registro de otro proyecto, aunque los dos sean del mismo gerente', function (string $metodo, string $ruta, array $datos) {
    $otro = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    $partesAjenas = Planificacion::completa($otro);
    $url = str_replace((string) $otro->id, (string) $this->proyecto->id, planificacionUrl($ruta, $otro, $partesAjenas));

    $this->actingAs($this->gerente)->call($metodo, $url, $datos)->assertNotFound();
})->with(fn () => collect(planificacionRutas())->filter(fn (array $ruta, string $clave) => preg_match('/: (editar|guardar|eliminar)$/', $clave) === 1)->all());
