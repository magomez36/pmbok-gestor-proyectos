<?php

use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\Enums\Fase;
use App\Models\Enums\RolRaci;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Planificacion\AlcanceService;
use App\Services\Planificacion\AprobacionPlanificacion;
use App\Services\Planificacion\ComunicacionesService;
use App\Services\Planificacion\CronogramaService;
use App\Services\Planificacion\EntregablesPlanificacion;
use App\Services\Planificacion\EquipoService;
use App\Services\Planificacion\PlanService;
use App\Services\Planificacion\PresupuestoService;
use App\Services\Planificacion\RaciService;
use App\Services\Planificacion\ReglasPlanificacion;
use App\Services\Planificacion\RiesgosService;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 9, FR-001 y FR-028: tras aprobar, las líneas base y el plan solo cambian con solicitudes de cambio
// (spec 008); el equipo, la RACI, los riesgos y las comunicaciones siguen vivos (research D-01).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    $this->actingAs($this->gerente);
    $this->partes = Planificacion::completa($this->proyecto);
    app(EntregablesPlanificacion::class)->sincronizar($this->proyecto);
    app(AprobacionPlanificacion::class)->aprobar($this->proyecto);
});

it('congela el enfoque, el alcance, el cronograma, el presupuesto y los criterios', function (Closure $accion) {
    expect(Planificacion::errores(fn () => $accion($this->proyecto, $this->partes)))->toBe(['planificacion' => [ReglasPlanificacion::MENSAJE_APROBADA]]);
})->with([
    'enfoque' => [fn ($p) => app(PlanService::class)->guardarEnfoque($p, ['enfoque' => EnfoqueDesarrollo::Hibrido, 'justificacion_enfoque' => 'x'])],
    'criterio' => [fn ($p) => app(PlanService::class)->agregarCriterio($p, 'calidad', ['descripcion' => 'a', 'metrica' => 'b', 'objetivo' => 'c'])],
    'alcance' => [fn ($p) => app(AlcanceService::class)->crear($p, Planificacion::datosDeElemento(['codigo' => '9']))],
    'eliminar un elemento' => [fn ($p, $partes) => app(AlcanceService::class)->eliminar($partes['paquete'])],
    'cronograma' => [fn ($p) => app(CronogramaService::class)->crear($p, Planificacion::datosDeActividad())],
    'editar una actividad' => [fn ($p, $partes) => app(CronogramaService::class)->actualizar($partes['actividades'][2], Planificacion::datosDeActividad(['nombre' => 'Otro']))],
    'presupuesto' => [fn ($p) => app(PresupuestoService::class)->crear($p, Planificacion::datosDePartida())],
]);

it('deja cambiar el equipo, la RACI, los riesgos y las comunicaciones', function () {
    [$ana, $luis] = $this->partes['miembros'];

    app(EquipoService::class)->crear($this->proyecto, Planificacion::datosDeMiembro(['nombre' => 'Nueva']));
    app(RaciService::class)->guardar($this->partes['raiz'], [$ana->id => RolRaci::Aprobador, $luis->id => RolRaci::Consultado]);
    app(RiesgosService::class)->crear($this->proyecto, Planificacion::datosDeRiesgo($ana->id));
    app(ComunicacionesService::class)->crear($this->proyecto, Planificacion::datosDeComunicacion([$this->partes['interesado']->id]));

    expect(Planificacion::cuenta('planificacion.miembro.creado'))->toBe(1)
        ->and(Planificacion::cuenta('planificacion.raci.actualizada'))->toBe(1)
        ->and(Planificacion::cuenta('planificacion.riesgo.creado'))->toBe(1)
        ->and(Planificacion::cuenta('planificacion.comunicacion.creada'))->toBe(1);
});

it('muestra el modo lectura con el aviso y los enlaces a la spec 008', function (string $ruta) {
    $this->get(route($ruta, $this->proyecto))
        ->assertOk()
        ->assertSeeText(ReglasPlanificacion::MENSAJE_APROBADA)
        ->assertSee(route('control.cambios.index', $this->proyecto), false)
        ->assertSee(route('control.lineas-base.index', $this->proyecto), false);
})->with(['planificacion.enfoque.edit', 'planificacion.alcance.index', 'planificacion.cronograma.index', 'planificacion.presupuesto.index', 'planificacion.criterios.index']);

it('redirige los formularios congelados con el motivo', function () {
    $this->get(route('planificacion.cronograma.edit', [$this->proyecto, $this->partes['actividades'][0]->id]))
        ->assertRedirect(route('planificacion.cronograma.index', $this->proyecto))
        ->assertSessionHasErrors(['planificacion' => ReglasPlanificacion::MENSAJE_APROBADA]);
});
