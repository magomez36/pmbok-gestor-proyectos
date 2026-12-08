<?php

use App\Models\Actividad;
use App\Models\CostoReal;
use App\Models\EntregableProducto;
use App\Models\Enums\EstadoEntregableProducto;
use App\Models\Enums\Fase;
use App\Models\Incidente;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\RegistroHoras;
use App\Models\Tarea;
use App\Models\User;
use App\Services\Acceso\Proyectos\AccesoProyectos;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 007, historia 6: aislamiento de las 38 rutas de la ejecución (FR-021, FR-026, SC-005; R-8.1; contracts/rutas-http.md;
// research D-06). El gerente ajeno recibe 404 (y queda en la bitácora); el Superadmin (PMO) solo consulta.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Ejecucion::fijarHora();
    $this->gerente = User::factory()->gerente()->create();
    $this->otroGerente = User::factory()->gerente()->create();
    $this->superadmin = User::factory()->superadmin()->create();
    ['proyecto' => $this->proyecto, 'partes' => $this->partes] = Ejecucion::proyecto($this->gerente);
    $this->proyecto->forceFill(['nombre' => 'Portal secreto de becas'])->save();
    $this->registros = ejecucionRegistros($this->proyecto, $this->partes);
});

afterEach(fn () => CarbonImmutable::setTestNow());

/**
 * Un registro de cada tipo, para las rutas con parámetro.
 *
 * @param  array<string, mixed>  $partes
 * @return array<string, string>
 */
function ejecucionRegistros(Proyecto $proyecto, array $partes): array
{
    $id = ['proyecto_id' => $proyecto->id];
    $tarea = Tarea::factory()->create([...$id, 'actividad_id' => $partes['actividades'][0]->id]);

    return [
        'tarea' => $tarea->id,
        'actividad' => $partes['actividades'][2]->id,
        'registro' => RegistroHoras::factory()->create([...$id, 'tarea_id' => $tarea->id, 'miembro_id' => $partes['miembros'][0]->id])->id,
        'costo' => CostoReal::factory()->create([...$id, 'tarea_id' => $tarea->id])->id,
        'incidente' => Incidente::factory()->create([...$id, 'responsable_miembro_id' => $partes['miembros'][0]->id])->id,
        'entregable' => EntregableProducto::factory()->create([...$id, 'estado' => EstadoEntregableProducto::Presentado,
            'presentaciones' => [['presentado_en' => '2027-03-10T10:00:00Z', 'resultado' => null, 'decidido_en' => null, 'decidido_por' => null, 'motivo' => null]]])->id,
    ];
}

/**
 * Las 38 rutas de la 007: [método, nombre, datos, 'ver' o 'gestionar'].
 *
 * @return array<string, array{0: string, 1: string, 2: array<string, mixed>, 3: string}>
 */
function ejecucionRutas(): array
{
    $tarea = ['titulo' => 'x', 'porcentaje_avance' => '0', 'estado' => 'por_hacer'];
    $horas = ['tarea_id' => 'x', 'miembro_id' => 'x', 'fecha' => '2027-03-15', 'horas' => '1'];
    $costo = ['fecha' => '2027-03-15', 'concepto' => 'x', 'tipo' => 'servicio', 'monto' => '1,00'];
    $incidente = ['titulo' => 'x', 'descripcion' => 'x', 'prioridad' => 'baja', 'responsable_miembro_id' => 'x', 'reportado_por_cliente' => 'no'];

    return [
        'resumen' => ['GET', 'ejecucion.resumen', [], 'ver'],
        'tablero' => ['GET', 'ejecucion.tareas.index', [], 'ver'],
        'formulario de tarea' => ['GET', 'ejecucion.tareas.create', [], 'gestionar'],
        'crear tarea' => ['POST', 'ejecucion.tareas.store', $tarea, 'gestionar'],
        'tareas del cronograma' => ['POST', 'ejecucion.tareas.generar', [], 'gestionar'],
        'editar tarea' => ['GET', 'ejecucion.tareas.edit', [], 'gestionar'],
        'guardar tarea' => ['PUT', 'ejecucion.tareas.update', $tarea, 'gestionar'],
        'mover tarea' => ['PATCH', 'ejecucion.tareas.mover', ['estado' => 'hecha'], 'gestionar'],
        'eliminar tarea' => ['DELETE', 'ejecucion.tareas.destroy', [], 'gestionar'],
        'hitos' => ['GET', 'ejecucion.hitos.index', [], 'ver'],
        'editar hito' => ['GET', 'ejecucion.hitos.edit', [], 'gestionar'],
        'guardar hito' => ['PUT', 'ejecucion.hitos.update', ['cumplido' => 'si', 'fecha' => '2027-03-15'], 'gestionar'],
        'horas y costos' => ['GET', 'ejecucion.trabajo.index', [], 'ver'],
        'formulario de horas' => ['GET', 'ejecucion.horas.create', [], 'gestionar'],
        'registrar horas' => ['POST', 'ejecucion.horas.store', $horas, 'gestionar'],
        'editar horas' => ['GET', 'ejecucion.horas.edit', [], 'gestionar'],
        'guardar horas' => ['PUT', 'ejecucion.horas.update', $horas, 'gestionar'],
        'eliminar horas' => ['DELETE', 'ejecucion.horas.destroy', [], 'gestionar'],
        'formulario de costo' => ['GET', 'ejecucion.costos.create', [], 'gestionar'],
        'registrar costo' => ['POST', 'ejecucion.costos.store', $costo, 'gestionar'],
        'editar costo' => ['GET', 'ejecucion.costos.edit', [], 'gestionar'],
        'guardar costo' => ['PUT', 'ejecucion.costos.update', $costo, 'gestionar'],
        'eliminar costo' => ['DELETE', 'ejecucion.costos.destroy', [], 'gestionar'],
        'incidentes' => ['GET', 'ejecucion.incidentes.index', [], 'ver'],
        'formulario de incidente' => ['GET', 'ejecucion.incidentes.create', [], 'gestionar'],
        'registrar incidente' => ['POST', 'ejecucion.incidentes.store', $incidente, 'gestionar'],
        'editar incidente' => ['GET', 'ejecucion.incidentes.edit', [], 'gestionar'],
        'guardar incidente' => ['PUT', 'ejecucion.incidentes.update', $incidente, 'gestionar'],
        'estado del incidente' => ['PATCH', 'ejecucion.incidentes.estado', ['estado' => 'en_proceso'], 'gestionar'],
        'entregables' => ['GET', 'ejecucion.entregables.index', [], 'ver'],
        'formulario de entregable' => ['GET', 'ejecucion.entregables.create', [], 'gestionar'],
        'crear entregable' => ['POST', 'ejecucion.entregables.store', ['nombre' => 'x'], 'gestionar'],
        'editar entregable' => ['GET', 'ejecucion.entregables.edit', [], 'gestionar'],
        'guardar entregable' => ['PUT', 'ejecucion.entregables.update', ['nombre' => 'x'], 'gestionar'],
        'eliminar entregable' => ['DELETE', 'ejecucion.entregables.destroy', [], 'gestionar'],
        'presentar entregable' => ['POST', 'ejecucion.entregables.presentar', [], 'gestionar'],
        'decisión' => ['GET', 'ejecucion.entregables.decision.create', [], 'gestionar'],
        'registrar decisión' => ['POST', 'ejecucion.entregables.decision.store', ['resultado' => 'aceptado', 'decidido_por' => 'x'], 'gestionar'],
    ];
}

/** @param  array<string, string>  $registros */
function ejecucionUrl(string $ruta, Proyecto $proyecto, array $registros): string
{
    $parametros = ['proyecto' => $proyecto];
    foreach (app('router')->getRoutes()->getByName($ruta)->parameterNames() as $nombre) {
        if ($nombre !== 'proyecto') {
            $parametros[$nombre] = $registros[$nombre];
        }
    }

    return route($ruta, $parametros);
}

/** Estado de los datos que la 007 puede cambiar. */
function ejecucionEstado(): array
{
    return [
        Tarea::query()->get()->map->getAttributes()->all(),
        RegistroHoras::query()->get()->map->getAttributes()->all(),
        CostoReal::query()->get()->map->getAttributes()->all(),
        Incidente::query()->get()->map->getAttributes()->all(),
        EntregableProducto::query()->get()->map->getAttributes()->all(),
        Actividad::query()->get(['porcentaje_avance', 'inicio_real', 'fin_real', 'hito_cumplido_en'])->map->getAttributes()->all(),
        RegistroAuditoria::query()->where('accion', 'like', 'ejecucion.%')->count(),
    ];
}

it('cubre las 38 rutas del contrato', function () {
    $delArea = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn ($ruta) => str_starts_with((string) $ruta->getName(), 'ejecucion.'))
        ->map(fn ($ruta) => $ruta->getName())->sort()->values()->all();

    expect($delArea)->toHaveCount(38)
        ->and($delArea)->toBe(collect(ejecucionRutas())->pluck(1)->sort()->values()->all());
});

it('responde 404 a un gerente ajeno en todas las rutas, sin cambiar nada, y lo registra', function (string $metodo, string $ruta, array $datos) {
    $antes = ejecucionEstado();

    $this->actingAs($this->otroGerente)->call($metodo, ejecucionUrl($ruta, $this->proyecto, $this->registros), $datos)
        ->assertNotFound()
        ->assertDontSee('Portal secreto de becas');

    $registro = RegistroAuditoria::query()->where('accion', 'acceso.denegado')->sole();
    expect($registro->actor_id)->toBe((string) $this->otroGerente->getKey())
        ->and(ejecucionEstado())->toEqual($antes);
})->with(ejecucionRutas());

it('el Superadmin consulta sin acciones y recibe 403 con el mensaje de solo lectura al intentar cambiar algo', function (string $metodo, string $ruta, array $datos, string $permiso) {
    $antes = ejecucionEstado();
    $respuesta = $this->actingAs($this->superadmin)->call($metodo, ejecucionUrl($ruta, $this->proyecto, $this->registros), $datos);

    if ($permiso === 'ver') {
        $respuesta->assertOk()
            ->assertDontSee('>Editar', false)
            ->assertDontSee('Mover a')
            ->assertDontSee('Registrar horas')
            ->assertDontSee('Presentar al cliente')
            ->assertDontSee('Registrar el cumplimiento');
    } else {
        $respuesta->assertForbidden()->assertSee(AccesoProyectos::MENSAJE_SOLO_LECTURA);

        $registro = RegistroAuditoria::query()->where('accion', 'acceso.denegado')->sole();
        expect($registro->actor_id)->toBe((string) $this->superadmin->getKey())
            ->and($registro->datos['codigo'])->toBe(403);
    }

    expect(ejecucionEstado())->toEqual($antes);
})->with(ejecucionRutas());

it('el gerente asignado puede usar todas las rutas (sin 403 ni 404)', function (string $metodo, string $ruta, array $datos) {
    $respuesta = $this->actingAs($this->gerente)->call($metodo, ejecucionUrl($ruta, $this->proyecto, $this->registros), $datos);

    expect($respuesta->getStatusCode())->toBeIn([200, 302]);

    // Toda pantalla de la ejecución muestra el indicador del ciclo de vida (FR-022).
    if ($respuesta->getStatusCode() === 200) {
        $respuesta->assertSee('aria-label="Ciclo de vida de', false);
    }
})->with(ejecucionRutas());

it('manda al login a quien no ha iniciado sesión', function (string $metodo, string $ruta, array $datos) {
    $this->call($metodo, ejecucionUrl($ruta, $this->proyecto, $this->registros), $datos)->assertRedirect(route('login'));
})->with(ejecucionRutas());

it('responde 404 a un registro de otro proyecto, aunque los dos sean del mismo gerente', function (string $metodo, string $ruta, array $datos) {
    ['proyecto' => $otro, 'partes' => $partesAjenas] = Ejecucion::proyecto($this->gerente, Fase::Ejecucion, 'PRY-701');
    $url = str_replace((string) $otro->id, (string) $this->proyecto->id, ejecucionUrl($ruta, $otro, ejecucionRegistros($otro, $partesAjenas)));

    $this->actingAs($this->gerente)->call($metodo, $url, $datos)->assertNotFound();
})->with(fn () => collect(ejecucionRutas())->filter(fn (array $ruta) => preg_match('/\.(edit|update|destroy|mover|estado|presentar|decision\.create|decision\.store)$/', $ruta[1]) === 1)->all());
