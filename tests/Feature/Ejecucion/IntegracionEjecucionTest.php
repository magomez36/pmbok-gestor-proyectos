<?php

use App\Contracts\Indicadores\ServicioIndicadores;
use App\Models\Actividad;
use App\Models\Enums\EstadoTarea;
use App\Models\Enums\Fase;
use App\Models\Tarea;
use App\Models\User;
use App\Services\Ejecucion\AvanceActividades;
use App\Services\Ejecucion\CostosService;
use App\Services\Ejecucion\EntregasService;
use App\Services\Ejecucion\HorasService;
use App\Services\Ejecucion\TareasService;
use App\Services\Planificacion\AprobacionPlanificacion;
use App\Services\Planificacion\EntregablesPlanificacion;
use App\Services\Portafolio\Fases\MotorFases;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 007, SC-004 y plan.md §4 (criterio de la 007): el avance real y el costo real quedan disponibles para el valor
// ganado de la spec 008, y con los entregables obligatorios completos el proyecto puede pasar a Seguimiento y control.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Ejecucion::fijarHora();
    $this->gerente = User::factory()->gerente()->create();
    Auth::login($this->gerente);
    ['proyecto' => $this->proyecto, 'partes' => $partes] = Ejecucion::proyecto($this->gerente, Fase::Planificacion);
    app(EntregablesPlanificacion::class)->sincronizar($this->proyecto);
    app(AprobacionPlanificacion::class)->aprobar($this->proyecto);
    $this->proyecto->forceFill(['fase' => Fase::Ejecucion])->save();
    [$this->ana, $this->luis] = $partes['miembros'];
    [$this->analisis, $this->desarrollo, $this->hito] = $partes['actividades'];
    $this->ana->forceFill(['costo_hora_centavos' => 3000])->save();
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('el valor ganado de la 008 usa el avance y el costo real registrados en la ejecución', function () {
    $tareas = app(TareasService::class);
    $tareas->generarDesdeCronograma($this->proyecto);
    $analisis = Tarea::query()->where('actividad_id', $this->analisis->id)->sole();
    $desarrollo = Tarea::query()->where('actividad_id', $this->desarrollo->id)->sole();

    $tareas->mover($analisis, EstadoTarea::Hecha);
    $tareas->actualizar($desarrollo, ['titulo' => 'Desarrollo', 'descripcion' => null, 'actividad_id' => $this->desarrollo->id, 'elemento_alcance_id' => null,
        'responsable_miembro_id' => $this->luis->id, 'inicio_planificado' => null, 'fin_planificado' => null, 'porcentaje_avance' => 50, 'estado' => EstadoTarea::EnProgreso]);
    app(HorasService::class)->registrar($this->proyecto, ['tarea_id' => $analisis->id, 'miembro_id' => $this->ana->id, 'fecha' => CarbonImmutable::parse('2027-03-12', 'UTC'), 'horas' => 10.0, 'descripcion' => null]);
    app(CostosService::class)->registrar($this->proyecto, ['fecha' => CarbonImmutable::parse('2027-03-12', 'UTC'), 'concepto' => 'Licencia', 'tipo' => 'licencia', 'monto_centavos' => 50_000, 'tarea_id' => null, 'partida_id' => null]);
    app(AvanceActividades::class)->marcarHito($this->hito, CarbonImmutable::parse('2027-03-15', 'UTC'));

    expect(Actividad::query()->find($this->analisis->id)->porcentaje_avance)->toBe(100)
        ->and(Actividad::query()->find($this->desarrollo->id)->porcentaje_avance)->toBe(50);

    $vg = app(ServicioIndicadores::class)->valorGanado($this->proyecto->fresh(), CarbonImmutable::parse('2027-03-15', 'UTC'));

    expect($vg->bac)->toBe(3_000_000)
        ->and($vg->ev)->toBe(2_000_000)
        ->and($vg->ac)->toBe(80_000);
});

it('con los entregables obligatorios completos se puede pasar a Seguimiento y control', function () {
    $motor = app(MotorFases::class);
    expect($motor->impedimentoParaAvanzar($this->proyecto->fresh()))->not->toBeNull();

    $tareas = app(TareasService::class);
    $tareas->generarDesdeCronograma($this->proyecto);
    foreach (Tarea::query()->get() as $tarea) {
        $tareas->actualizar($tarea, ['titulo' => $tarea->titulo, 'descripcion' => null, 'actividad_id' => $tarea->actividad_id, 'elemento_alcance_id' => null,
            'responsable_miembro_id' => $this->ana->id, 'inicio_planificado' => null, 'fin_planificado' => null, 'porcentaje_avance' => 10, 'estado' => EstadoTarea::EnProgreso]);
    }
    app(HorasService::class)->registrar($this->proyecto, ['tarea_id' => Tarea::query()->first()->id, 'miembro_id' => $this->ana->id, 'fecha' => CarbonImmutable::parse('2027-03-15', 'UTC'), 'horas' => 4.0, 'descripcion' => null]);
    $entregas = app(EntregasService::class);
    $entregable = $entregas->crear($this->proyecto, ['nombre' => 'Formularios', 'descripcion' => null, 'elemento_alcance_id' => null]);
    $entregas->presentar($entregable);

    expect($motor->impedimentoParaAvanzar($this->proyecto->fresh()))->toBeNull()
        ->and(Ejecucion::entregableCompleto($this->proyecto, Ejecucion::INCIDENTES))->toBeFalse();
});
