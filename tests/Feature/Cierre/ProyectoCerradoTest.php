<?php

use App\Models\Interesado;
use App\Models\LeccionAprendida;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\Tarea;
use App\Models\User;
use App\Services\Cierre\ReglasCierre;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Cierre\Soporte\Cierre;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 009, historia 4; FR-014, SC-004: un proyecto cerrado se consulta entero y no admite cambios en ninguna fase.

beforeEach(function () {
    Ejecucion::fijarHora();
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->cerrado()->create(['codigo' => 'PRY-950']);
    $this->partes = Planificacion::completa($this->proyecto);
    Cierre::lineasBase($this->proyecto);
});

it('rechaza las altas de todas las fases sin cambiar nada', function (string $ruta, string $modelo, Closure $datos) {
    $antes = [$modelo::query()->count(), RegistroAuditoria::query()->where('accion', '!=', 'acceso.denegado')->count()];

    $respuesta = $this->actingAs($this->gerente)->post(route($ruta, $this->proyecto), $datos($this->partes));

    expect($respuesta->status())->toBeIn([302, 403])
        ->and([$modelo::query()->count(), RegistroAuditoria::query()->where('accion', '!=', 'acceso.denegado')->count()])->toBe($antes);
})->with([
    'Inicio: interesado' => ['inicio.interesados.store', Interesado::class, fn () => [
        'nombre' => 'Ana', 'cargo' => 'Directora', 'organizacion' => 'UTPL', 'es_interno' => '1', 'poder' => 'alto', 'interes' => 'alto',
        'estrategia' => 'Gestionar de cerca.', 'es_patrocinador' => '0',
    ]],
    'Planificación: miembro' => ['planificacion.equipo.store', MiembroEquipo::class, fn () => [
        'nombre' => 'Eva', 'rol' => 'Analista', 'dedicacion_porcentaje' => '50', 'costo_hora' => '20,00', 'fecha_alta' => '2027-01-10',
    ]],
    'Ejecución: tarea' => ['ejecucion.tareas.store', Tarea::class, fn () => ['titulo' => 'Tarea tardía', 'porcentaje_avance' => '0', 'estado' => 'por_hacer']],
    'Seguimiento y control: lección' => ['control.lecciones.store', LeccionAprendida::class, fn () => [
        'titulo' => 'Tarde', 'descripcion' => 'Algo.', 'categoria' => 'gestion', 'es_positiva' => '1', 'recomendacion' => 'Algo.', 'dominios' => ['medicion'],
    ]],
    'Cierre: consolidación' => ['cierre.lecciones.consolidar', LeccionAprendida::class, fn () => []],
]);

it('rechaza los cambios del cierre con el motivo', function () {
    $this->actingAs($this->gerente)->post(route('cierre.aceptacion.store', $this->proyecto), Cierre::aceptacion())
        ->assertSessionHasErrors(['cierre' => ReglasCierre::MENSAJE_CERRADO]);
    $this->post(route('cierre.aprobacion.store', $this->proyecto), Cierre::aprobacion())
        ->assertSessionHasErrors(['cierre' => ReglasCierre::MENSAJE_CERRADO]);
});

it('sigue pudiéndose consultar en todas las fases', function (string $ruta) {
    $this->actingAs($this->gerente)->get(route($ruta, $this->proyecto))->assertOk();
})->with([
    'proyectos.show', 'inicio.interesados.index', 'planificacion.resumen', 'ejecucion.resumen', 'control.lecciones.index',
    'cierre.resumen', 'cierre.aceptacion.show', 'cierre.informe.show', 'cierre.lecciones.index', 'cierre.aprobacion.show',
]);

it('aparece como cerrado y cuenta en el cuadro de mando del portafolio', function () {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)->get(route('proyectos.index'))->assertOk()->assertSee('PRY-950')->assertSee('Cerrado');
    $this->get(route('cmi.index'))->assertOk()->assertSee('PRY-950');
});
