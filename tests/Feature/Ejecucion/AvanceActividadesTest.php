<?php

use App\Models\Enums\EstadoTarea;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Ejecucion\AvanceActividades;
use App\Services\Ejecucion\TareasService;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 007, historia 2: FR-008 y FR-009; research D-02, D-15.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Ejecucion::fijarHora();
    $this->gerente = User::factory()->gerente()->create();
    Auth::login($this->gerente);
    ['proyecto' => $this->proyecto, 'partes' => $partes] = Ejecucion::proyecto($this->gerente);
    [$this->analisis, $this->desarrollo, $this->hito] = $partes['actividades'];
    $this->tareas = app(TareasService::class);
    $this->avance = app(AvanceActividades::class);
});

afterEach(fn () => CarbonImmutable::setTestNow());

function tareaDe(string $actividadId, array $cambios = []): array
{
    return ['titulo' => 'Tarea', 'descripcion' => null, 'actividad_id' => $actividadId, 'elemento_alcance_id' => null, 'responsable_miembro_id' => null,
        'inicio_planificado' => null, 'fin_planificado' => null, 'porcentaje_avance' => 0, 'estado' => EstadoTarea::PorHacer, ...$cambios];
}

it('recalcula el avance y las fechas reales de la actividad tras cada cambio de sus tareas', function () {
    $una = $this->tareas->crear($this->proyecto, tareaDe($this->analisis->id, ['estado' => EstadoTarea::EnProgreso, 'porcentaje_avance' => 50]));
    $otra = $this->tareas->crear($this->proyecto, tareaDe($this->analisis->id));

    expect($this->analisis->fresh()->porcentaje_avance)->toBe(25)
        ->and($this->analisis->fresh()->inicio_real->toDateString())->toBe('2027-03-15')
        ->and(Ejecucion::cambios(Ejecucion::registro('ejecucion.actividad.avance'))['porcentaje_avance'])->toBe([50, 25]);

    Ejecucion::fijarHora('2027-03-20 14:00:00');
    $this->tareas->mover($una, EstadoTarea::Hecha);
    $this->tareas->mover($otra->fresh(), EstadoTarea::Hecha);

    $actividad = $this->analisis->fresh();
    expect($actividad->porcentaje_avance)->toBe(100)
        ->and($actividad->fin_real->toDateString())->toBe('2027-03-20');

    $this->tareas->eliminar($otra->fresh());
    $this->tareas->eliminar($una->fresh());
    expect($this->analisis->fresh()->porcentaje_avance)->toBe(0)
        ->and($this->analisis->fresh()->inicio_real)->toBeNull()
        ->and($this->analisis->fresh()->fin_real)->toBeNull();
});

it('recalcula las dos actividades cuando una tarea cambia de actividad', function () {
    $tarea = $this->tareas->crear($this->proyecto, tareaDe($this->analisis->id, ['estado' => EstadoTarea::EnProgreso, 'porcentaje_avance' => 60]));

    $this->tareas->actualizar($tarea, tareaDe($this->desarrollo->id, ['estado' => EstadoTarea::EnProgreso, 'porcentaje_avance' => 60]));

    expect($this->analisis->fresh()->porcentaje_avance)->toBe(0)
        ->and($this->desarrollo->fresh()->porcentaje_avance)->toBe(60);
});

it('marca un hito como cumplido y lo desmarca, con su bitácora', function () {
    $this->avance->marcarHito($this->hito, CarbonImmutable::parse('2027-03-14', 'UTC'));

    $hito = $this->hito->fresh();
    expect($hito->hito_cumplido_en->toDateString())->toBe('2027-03-14')
        ->and($hito->porcentaje_avance)->toBe(100)
        ->and($hito->inicio_real->toDateString())->toBe('2027-03-14')
        ->and(Ejecucion::registro('ejecucion.hito.cumplido')->elemento_descripcion)->toBe('Hito: portal listo (PRY-700)');

    $this->avance->marcarHito($hito, null);
    expect($this->hito->fresh()->hito_cumplido_en)->toBeNull()
        ->and($this->hito->fresh()->porcentaje_avance)->toBe(0)
        ->and(Ejecucion::registro('ejecucion.hito.desmarcado'))->not->toBeNull();
});

it('acepta el cumplimiento de hoy en la zona de presentación y rechaza el de mañana', function () {
    $this->avance->marcarHito($this->hito, CarbonImmutable::parse('2027-03-15', 'UTC'));
    expect($this->hito->fresh()->hito_cumplido_en->toDateString())->toBe('2027-03-15');

    expect(Ejecucion::errores(fn () => $this->avance->marcarHito($this->hito->fresh(), CarbonImmutable::parse('2027-03-16', 'UTC'))))
        ->toBe(['fecha' => [AvanceActividades::MENSAJE_FECHA_FUTURA]]);
});

it('solo marca hitos y solo en las fases de trabajo', function () {
    expect(Ejecucion::errores(fn () => $this->avance->marcarHito($this->analisis, CarbonImmutable::parse('2027-03-14', 'UTC'))))
        ->toBe(['fecha' => [AvanceActividades::MENSAJE_NO_HITO]]);

    Proyecto::query()->whereKey($this->proyecto->id)->update(['fase' => Fase::Inicio->value]);
    expect(Ejecucion::errores(fn () => $this->avance->marcarHito($this->hito, null)))->toHaveKey('ejecucion');
});

it('lista los hitos por fecha planificada', function () {
    expect($this->avance->hitos($this->proyecto)->pluck('nombre')->all())->toBe(['Hito: portal listo']);
});
