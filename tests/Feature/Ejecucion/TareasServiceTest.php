<?php

use App\Models\Actividad;
use App\Models\CostoReal;
use App\Models\ElementoAlcance;
use App\Models\Enums\EstadoTarea;
use App\Models\Enums\Fase;
use App\Models\Incidente;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Tarea;
use App\Models\User;
use App\Services\Ejecucion\TareasService;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 007, historia 1: FR-004 a FR-007, FR-010; data-model.md → Tarea.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Ejecucion::fijarHora();
    $this->gerente = User::factory()->gerente()->create();
    Auth::login($this->gerente);
    ['proyecto' => $this->proyecto, 'partes' => $this->partes] = Ejecucion::proyecto($this->gerente);
    [$this->ana, $this->luis] = $this->partes['miembros'];
    [$this->analisis, $this->desarrollo, $this->hito] = $this->partes['actividades'];
    $this->tareas = app(TareasService::class);
});

afterEach(fn () => CarbonImmutable::setTestNow());

function datosTarea(array $cambios = []): array
{
    return [
        'titulo' => 'Entrevistar a los usuarios',
        'descripcion' => null,
        'actividad_id' => null,
        'elemento_alcance_id' => null,
        'responsable_miembro_id' => null,
        'inicio_planificado' => null,
        'fin_planificado' => null,
        'porcentaje_avance' => 0,
        'estado' => EstadoTarea::PorHacer,
        ...$cambios,
    ];
}

it('crea una tarea al final de su columna, con el elemento de su actividad y en la bitácora', function () {
    Tarea::factory()->create(['proyecto_id' => $this->proyecto->id, 'actividad_id' => $this->analisis->id, 'estado' => EstadoTarea::PorHacer, 'orden' => 4]);

    $tarea = $this->tareas->crear($this->proyecto, datosTarea(['actividad_id' => $this->analisis->id, 'responsable_miembro_id' => $this->ana->id]));

    expect($tarea->orden)->toBe(5)
        ->and($tarea->elemento_alcance_id)->toBe($this->partes['paquete']->id)
        ->and($tarea->inicio_real)->toBeNull()
        ->and(Ejecucion::cambios(Ejecucion::registro('ejecucion.tarea.creada'))['titulo'])->toBe([null, 'Entrevistar a los usuarios'])
        ->and(Ejecucion::registro('ejecucion.tarea.creada')->elemento_descripcion)->toBe('Entrevistar a los usuarios (PRY-700)');
});

it('fija las fechas reales al salir de Por hacer y al terminar, y las ajusta al volver', function () {
    $tarea = $this->tareas->crear($this->proyecto, datosTarea(['actividad_id' => $this->analisis->id]));

    $this->tareas->mover($tarea, EstadoTarea::EnProgreso);
    expect($tarea->fresh()->inicio_real->toDateString())->toBe('2027-03-15')
        ->and($tarea->fresh()->fin_real)->toBeNull();

    Ejecucion::fijarHora('2027-03-18 15:00:00');
    $this->tareas->mover($tarea->fresh(), EstadoTarea::Hecha);
    $hecha = $tarea->fresh();
    expect($hecha->porcentaje_avance)->toBe(100)
        ->and($hecha->inicio_real->toDateString())->toBe('2027-03-15')
        ->and($hecha->fin_real->toDateString())->toBe('2027-03-18')
        ->and(Ejecucion::cambios(Ejecucion::registro('ejecucion.tarea.movida')))->toHaveKeys(['estado', 'porcentaje_avance', 'fin_real']);

    $this->tareas->mover($hecha, EstadoTarea::EnRevision);
    expect($tarea->fresh()->fin_real)->toBeNull()->and($tarea->fresh()->inicio_real->toDateString())->toBe('2027-03-15');
});

it('aplica las mismas reglas de estado al editar', function () {
    $tarea = $this->tareas->crear($this->proyecto, datosTarea());

    $this->tareas->actualizar($tarea, datosTarea(['estado' => EstadoTarea::Hecha, 'porcentaje_avance' => 30]));

    expect($tarea->fresh()->porcentaje_avance)->toBe(100)
        ->and($tarea->fresh()->inicio_real->toDateString())->toBe('2027-03-15')
        ->and($tarea->fresh()->fin_real->toDateString())->toBe('2027-03-15')
        ->and(Ejecucion::registro('ejecucion.tarea.editada'))->not->toBeNull();
});

it('rechaza referencias que no son del proyecto, hitos y responsables dados de baja', function (string $campo) {
    $otro = Proyecto::factory()->enFase(Fase::Ejecucion)->create();
    $valores = [
        'actividad_id' => Actividad::factory()->create(['proyecto_id' => $otro->id])->id,
        'hito' => $this->hito->id,
        'elemento_alcance_id' => ElementoAlcance::factory()->create(['proyecto_id' => $otro->id])->id,
        'responsable_miembro_id' => MiembroEquipo::factory()->create(['proyecto_id' => $otro->id])->id,
        'baja' => MiembroEquipo::factory()->create(['proyecto_id' => $this->proyecto->id, 'fecha_baja' => CarbonImmutable::parse('2027-03-01', 'UTC')])->id,
    ];
    $clave = ['hito' => 'actividad_id', 'baja' => 'responsable_miembro_id'][$campo] ?? $campo;

    expect(Ejecucion::errores(fn () => $this->tareas->crear($this->proyecto, datosTarea([$clave => $valores[$campo]]))))->toHaveKey($clave)
        ->and(Tarea::query()->count())->toBe(0);
})->with(['actividad_id', 'hito', 'elemento_alcance_id', 'responsable_miembro_id', 'baja']);

it('conserva un responsable dado de baja si no cambia al editar', function () {
    $tarea = $this->tareas->crear($this->proyecto, datosTarea(['responsable_miembro_id' => $this->luis->id]));
    $this->luis->forceFill(['fecha_baja' => CarbonImmutable::parse('2027-03-10', 'UTC')])->save();

    $this->tareas->actualizar($tarea, datosTarea(['titulo' => 'Otro título', 'responsable_miembro_id' => $this->luis->id]));

    expect($tarea->fresh()->titulo)->toBe('Otro título');
});

it('crea las tareas desde el cronograma, una por actividad sin tareas que no es hito', function () {
    Tarea::factory()->create(['proyecto_id' => $this->proyecto->id, 'actividad_id' => $this->analisis->id, 'responsable_miembro_id' => $this->ana->id]);

    expect($this->tareas->generarDesdeCronograma($this->proyecto))->toBe(1);

    $nueva = Tarea::query()->where('actividad_id', $this->desarrollo->id)->sole();
    expect($nueva->titulo)->toBe('Desarrollo')
        ->and($nueva->estado)->toBe(EstadoTarea::PorHacer)
        ->and($nueva->porcentaje_avance)->toBe(0)
        ->and($nueva->inicio_planificado->toDateString())->toBe('2027-03-11')
        ->and($nueva->elemento_alcance_id)->toBe($this->partes['paquete']->id)
        ->and(Ejecucion::registro('ejecucion.tareas.generadas')->datos['tareas'])->toBe(1)
        ->and($this->tareas->generarDesdeCronograma($this->proyecto))->toBe(0);
});

it('completa el entregable de tareas cuando todas tienen responsable y lo reabre si no', function () {
    $tarea = $this->tareas->crear($this->proyecto, datosTarea(['responsable_miembro_id' => $this->ana->id]));
    expect(Ejecucion::entregableCompleto($this->proyecto, Ejecucion::TAREAS))->toBeTrue();

    $this->tareas->crear($this->proyecto, datosTarea());
    expect(Ejecucion::entregableCompleto($this->proyecto, Ejecucion::TAREAS))->toBeFalse();

    $this->tareas->eliminar(Tarea::query()->whereNull('responsable_miembro_id')->sole());
    expect(Ejecucion::entregableCompleto($this->proyecto, Ejecucion::TAREAS))->toBeTrue()
        ->and(Ejecucion::cambios(Ejecucion::registro('ejecucion.tarea.eliminada'))['titulo'])->toBe(['Entrevistar a los usuarios', null])
        ->and($tarea->fresh())->not->toBeNull();
});

it('no elimina una tarea con horas, costos o incidentes', function (string $registro) {
    $tarea = $this->tareas->crear($this->proyecto, datosTarea());
    match ($registro) {
        'horas' => RegistroHoras::factory()->create(['proyecto_id' => $this->proyecto->id, 'tarea_id' => $tarea->id, 'miembro_id' => $this->ana->id]),
        'costos' => CostoReal::factory()->create(['proyecto_id' => $this->proyecto->id, 'tarea_id' => $tarea->id]),
        default => Incidente::factory()->create(['proyecto_id' => $this->proyecto->id, 'tarea_id' => $tarea->id]),
    };

    expect($this->tareas->impedimentoParaEliminar($tarea))->toBe(TareasService::MENSAJE_CON_REGISTROS)
        ->and(Ejecucion::errores(fn () => $this->tareas->eliminar($tarea)))->toHaveKey('tarea')
        ->and($tarea->fresh())->not->toBeNull();
})->with(['horas', 'costos', 'incidentes']);

it('no guarda nada si la bitácora falla', function () {
    Ejecucion::hacerFallarLaBitacora();

    expect(fn () => $this->tareas->crear($this->proyecto, datosTarea(['responsable_miembro_id' => $this->ana->id])))->toThrow(RuntimeException::class)
        ->and(Tarea::query()->count())->toBe(0)
        ->and(Ejecucion::entregableCompleto($this->proyecto, Ejecucion::TAREAS))->toBeFalse();
});

it('no deja cambiar tareas fuera de las fases de trabajo', function () {
    Proyecto::query()->whereKey($this->proyecto->id)->update(['fase' => Fase::Cierre->value]);

    expect(Ejecucion::errores(fn () => $this->tareas->crear($this->proyecto, datosTarea())))->toHaveKey('ejecucion');
});

it('ordena el tablero por columnas y por orden', function () {
    $b = Tarea::factory()->create(['proyecto_id' => $this->proyecto->id, 'estado' => EstadoTarea::PorHacer, 'orden' => 2, 'titulo' => 'B']);
    $a = Tarea::factory()->create(['proyecto_id' => $this->proyecto->id, 'estado' => EstadoTarea::PorHacer, 'orden' => 1, 'titulo' => 'A']);
    Tarea::factory()->create(['proyecto_id' => $this->proyecto->id, 'estado' => EstadoTarea::Hecha, 'orden' => 1, 'titulo' => 'C']);

    $tablero = $this->tareas->tablero($this->proyecto);

    expect(array_keys($tablero))->toBe(['por_hacer', 'en_progreso', 'en_revision', 'hecha'])
        ->and($tablero['por_hacer']->pluck('titulo')->all())->toBe(['A', 'B'])
        ->and($tablero['en_progreso'])->toBeEmpty()
        ->and($tablero['hecha']->pluck('titulo')->all())->toBe(['C']);
});
