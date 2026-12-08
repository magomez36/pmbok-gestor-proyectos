<?php

use App\Models\Actividad;
use App\Models\ElementoAlcance;
use App\Models\Enums\Fase;
use App\Models\MiembroEquipo;
use App\Models\PartidaPresupuesto;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Models\User;
use App\Services\Planificacion\CronogramaService;
use App\Services\Planificacion\ReglasPlanificacion;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 3: cronograma con dependencias e hitos (FR-011 a FR-015; data-model.md → actividades; research D-13).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create(['codigo' => 'PRY-605']);
    Auth::login($this->gerente);
    $this->servicio = app(CronogramaService::class);
});

function dia(string $fecha): CarbonImmutable
{
    return CarbonImmutable::parse($fecha, 'UTC');
}

it('crea una actividad con los campos reales vacíos y la deja en la bitácora', function () {
    $elemento = ElementoAlcance::factory()->create(['proyecto_id' => $this->proyecto->id]);
    $miembro = MiembroEquipo::factory()->create(['proyecto_id' => $this->proyecto->id]);

    $actividad = $this->servicio->crear($this->proyecto, Planificacion::datosDeActividad(['elemento_alcance_id' => $elemento->id, 'responsable_miembro_id' => $miembro->id]));

    expect($actividad->porcentaje_avance)->toBe(0)
        ->and($actividad->inicio_real)->toBeNull()
        ->and($actividad->fin_real)->toBeNull()
        ->and($actividad->hito_cumplido_en)->toBeNull()
        ->and($actividad->inicio_planificado->toDateString())->toBe('2027-03-01')
        ->and(Planificacion::registro('planificacion.actividad.creada')->elemento_descripcion)->toBe('Análisis (PRY-605)');
});

it('completa el entregable del cronograma solo cuando hay un hito', function () {
    $this->servicio->crear($this->proyecto, Planificacion::datosDeActividad());

    expect(Planificacion::entregableCompleto($this->proyecto, Planificacion::CRONOGRAMA))->toBeFalse();

    $this->servicio->crear($this->proyecto, Planificacion::datosDeActividad(['nombre' => 'Hito', 'inicio_planificado' => dia('2027-03-10'), 'es_hito' => true, 'valor_planificado_centavos' => 0]));

    expect(Planificacion::entregableCompleto($this->proyecto, Planificacion::CRONOGRAMA))->toBeTrue();
});

it('rechaza elemento o responsable de otro proyecto', function () {
    expect(Planificacion::errores(fn () => $this->servicio->crear($this->proyecto, Planificacion::datosDeActividad(['elemento_alcance_id' => ElementoAlcance::factory()->create()->id]))))
        ->toBe(['elemento_alcance_id' => ['Elige un elemento del alcance de este proyecto.']])
        ->and(Planificacion::errores(fn () => $this->servicio->crear($this->proyecto, Planificacion::datosDeActividad(['responsable_miembro_id' => MiembroEquipo::factory()->create()->id]))))
        ->toBe(['responsable_miembro_id' => ['Elige un miembro del equipo de este proyecto.']]);
});

it('valida las dependencias contra el cronograma del proyecto', function () {
    $analisis = $this->servicio->crear($this->proyecto, Planificacion::datosDeActividad());
    $ajena = Actividad::factory()->create();

    expect(Planificacion::errores(fn () => $this->servicio->crear($this->proyecto, Planificacion::datosDeActividad([
        'nombre' => 'Desarrollo', 'inicio_planificado' => dia('2027-03-05'), 'fin_planificado' => dia('2027-03-20'),
        'dependencias' => [['actividad_id' => $analisis->id, 'tipo' => 'fs', 'desfase_dias' => 0]],
    ]))))->toBe(['dependencias' => ['«Desarrollo» depende de «Análisis» (fin a inicio) y no puede empezar antes del 10/03/2027.']])
        ->and(Planificacion::errores(fn () => $this->servicio->crear($this->proyecto, Planificacion::datosDeActividad([
            'dependencias' => [['actividad_id' => $ajena->id, 'tipo' => 'fs', 'desfase_dias' => 0]],
        ]))))->toBe(['dependencias' => ['Elige como predecesoras actividades del cronograma de este proyecto.']]);
});

it('no deja crear un ciclo al editar', function () {
    $a = $this->servicio->crear($this->proyecto, Planificacion::datosDeActividad(['nombre' => 'A']));
    $b = $this->servicio->crear($this->proyecto, Planificacion::datosDeActividad(['nombre' => 'B', 'inicio_planificado' => dia('2027-03-10'), 'fin_planificado' => dia('2027-03-12'),
        'dependencias' => [['actividad_id' => $a->id, 'tipo' => 'fs', 'desfase_dias' => 0]]]));

    expect(Planificacion::errores(fn () => $this->servicio->actualizar($a, Planificacion::datosDeActividad(['nombre' => 'A',
        'dependencias' => [['actividad_id' => $b->id, 'tipo' => 'ss', 'desfase_dias' => -30]]]))))
        ->toBe(['dependencias' => ['Las dependencias forman un ciclo: «B» ya depende, directa o indirectamente, de esta actividad.']]);
});

it('edita sin tocar el avance ni las fechas reales, con anterior y nuevo en la bitácora', function () {
    $actividad = $this->servicio->crear($this->proyecto, Planificacion::datosDeActividad());
    Actividad::query()->whereKey($actividad->id)->update(['porcentaje_avance' => 40]);

    $this->servicio->actualizar($actividad->fresh(), Planificacion::datosDeActividad(['fin_planificado' => dia('2027-03-12')]));

    expect($actividad->fresh()->porcentaje_avance)->toBe(40)
        ->and(Planificacion::cambios(Planificacion::registro('planificacion.actividad.editada')))->toBe(['fin_planificado' => ['2027-03-10T00:00:00Z', '2027-03-12T00:00:00Z']]);
});

it('no elimina una actividad con referencias y dice cuáles', function (Closure $referencia, string $texto) {
    $actividad = $this->servicio->crear($this->proyecto, Planificacion::datosDeActividad());
    $referencia($actividad);

    expect(Planificacion::errores(fn () => $this->servicio->eliminar($actividad)))->toBe(['actividad' => ["No se puede eliminar: {$texto}."]]);
})->with([
    'sucesora' => [fn (Actividad $a) => Actividad::factory()->create(['proyecto_id' => $a->proyecto_id, 'nombre' => 'Desarrollo', 'dependencias' => [['actividad_id' => $a->id, 'tipo' => 'fs', 'desfase_dias' => 0]]]), 'es predecesora de «Desarrollo»'],
    'partida' => [fn (Actividad $a) => PartidaPresupuesto::factory()->create(['proyecto_id' => $a->proyecto_id, 'actividad_id' => $a->id]), 'tiene 1 partida del presupuesto'],
    'tarea' => [fn (Actividad $a) => Tarea::factory()->create(['proyecto_id' => $a->proyecto_id, 'actividad_id' => $a->id]), 'tiene 1 tarea'],
]);

it('elimina una actividad sin referencias y reabre el entregable si ya no hay hitos', function () {
    $this->servicio->crear($this->proyecto, Planificacion::datosDeActividad());
    $hito = $this->servicio->crear($this->proyecto, Planificacion::datosDeActividad(['nombre' => 'Hito', 'inicio_planificado' => dia('2027-03-10'), 'es_hito' => true, 'valor_planificado_centavos' => 0]));

    $this->servicio->eliminar($hito);

    expect(Planificacion::entregableCompleto($this->proyecto, Planificacion::CRONOGRAMA))->toBeFalse()
        ->and(Planificacion::registro('planificacion.actividad.eliminada'))->not->toBeNull();
});

it('lista en orden de inicio y da el cronograma en el formato de las reglas', function () {
    $this->servicio->crear($this->proyecto, Planificacion::datosDeActividad(['nombre' => 'Segunda', 'inicio_planificado' => dia('2027-03-11'), 'fin_planificado' => dia('2027-03-20')]));
    $this->servicio->crear($this->proyecto, Planificacion::datosDeActividad(['nombre' => 'Primera']));

    expect($this->servicio->listar($this->proyecto)->pluck('nombre')->all())->toBe(['Primera', 'Segunda'])
        ->and(CronogramaService::paraReglas($this->servicio->listar($this->proyecto))[0])->toMatchArray(['nombre' => 'Primera', 'inicio' => '2027-03-01', 'fin' => '2027-03-10', 'dependencias' => []]);
});

it('solo cambia el cronograma en Planificación y sin aprobar', function () {
    $ejecucion = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Ejecucion)->create();

    expect(Planificacion::errores(fn () => $this->servicio->crear($ejecucion, Planificacion::datosDeActividad())))->toHaveKey(ReglasPlanificacion::CAMPO);
});

it('no guarda nada si la bitácora falla', function () {
    Planificacion::hacerFallarLaBitacora();

    expect(fn () => $this->servicio->crear($this->proyecto, Planificacion::datosDeActividad()))->toThrow(RuntimeException::class)
        ->and(Actividad::query()->count())->toBe(0);
});
