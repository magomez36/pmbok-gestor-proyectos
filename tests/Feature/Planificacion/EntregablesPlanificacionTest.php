<?php

use App\Models\Actividad;
use App\Models\AsignacionRaci;
use App\Models\Comunicacion;
use App\Models\ElementoAlcance;
use App\Models\EntregableProyecto;
use App\Models\Enums\Fase;
use App\Models\Enums\RolRaci;
use App\Models\Enums\TipoLineaBase;
use App\Models\LineaBase;
use App\Models\PartidaPresupuesto;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\Riesgo;
use App\Models\User;
use App\Services\Planificacion\EntregablesPlanificacion;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, FR-003; data-model.md → "Entregables de la fase de Planificación"; research D-08.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    Auth::login($this->gerente);
    $this->entregables = app(EntregablesPlanificacion::class);
});

function evaluacion(Proyecto $proyecto): array
{
    return array_map(fn (array $e) => [$e['cumple'], $e['motivo']], app(EntregablesPlanificacion::class)->evaluar($proyecto));
}

it('evalúa los nueve entregables de la Planificación en el orden del catálogo', function () {
    expect(array_keys($this->entregables->evaluar($this->proyecto)))->toBe(EntregablesPlanificacion::CLAVES)
        ->and(EntregablesPlanificacion::CLAVES)->toHaveCount(9);
});

it('da todos por pendientes con su motivo en un proyecto sin planificación', function () {
    expect(evaluacion($this->proyecto))->toBe([
        Planificacion::ENFOQUE => [false, 'Falta elegir el enfoque de desarrollo.'],
        Planificacion::ALCANCE => [false, 'Todavía no hay elementos del alcance.'],
        Planificacion::CRONOGRAMA => [false, 'Falta al menos una actividad.'],
        Planificacion::PRESUPUESTO => [false, 'Falta al menos una partida que no sea de reserva.'],
        Planificacion::RACI => [false, 'Todavía no hay elementos de primer nivel en el alcance.'],
        Planificacion::RIESGOS => [false, 'Todavía no hay riesgos registrados.'],
        Planificacion::COMUNICACIONES => [false, 'Todavía no hay comunicaciones en el plan.'],
        Planificacion::CRITERIOS => [false, 'Falta elegir el enfoque de desarrollo.'],
        Planificacion::LINEAS_BASE => [false, 'Falta aprobar la planificación.'],
    ]);
});

it('da por cumplidos los ocho previos con una planificación completa', function () {
    Planificacion::completa($this->proyecto);
    $evaluacion = evaluacion($this->proyecto);

    expect(collect($evaluacion)->except(Planificacion::LINEAS_BASE)->every(fn (array $e) => $e === [true, null]))->toBeTrue()
        ->and($evaluacion[Planificacion::LINEAS_BASE][0])->toBeFalse();
});

it('exige al menos un hito en el cronograma', function () {
    Actividad::factory()->create(['proyecto_id' => $this->proyecto->id]);

    expect(evaluacion($this->proyecto)[Planificacion::CRONOGRAMA])->toBe([false, 'Falta al menos un hito.']);

    Actividad::factory()->hito()->create(['proyecto_id' => $this->proyecto->id]);

    expect(evaluacion($this->proyecto)[Planificacion::CRONOGRAMA])->toBe([true, null]);
});

it('no da el presupuesto por hecho con solo la reserva', function () {
    PartidaPresupuesto::factory()->create(['proyecto_id' => $this->proyecto->id, 'es_reserva' => true]);

    expect(evaluacion($this->proyecto)[Planificacion::PRESUPUESTO][0])->toBeFalse();
});

it('exige un Aprobador y un Responsable en cada elemento de primer nivel', function () {
    $completo = ElementoAlcance::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => '1', 'nombre' => 'Portal']);
    $incompleto = ElementoAlcance::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => '2', 'nombre' => 'App']);
    ElementoAlcance::factory()->hijoDe($completo)->create(); // las hojas no son filas de la RACI
    AsignacionRaci::factory()->create(['proyecto_id' => $this->proyecto->id, 'elemento_alcance_id' => $completo->id, 'rol' => RolRaci::Aprobador]);
    AsignacionRaci::factory()->create(['proyecto_id' => $this->proyecto->id, 'elemento_alcance_id' => $completo->id, 'rol' => RolRaci::Responsable]);
    AsignacionRaci::factory()->create(['proyecto_id' => $this->proyecto->id, 'elemento_alcance_id' => $incompleto->id, 'rol' => RolRaci::Responsable]);

    expect(evaluacion($this->proyecto)[Planificacion::RACI])->toBe([false, 'Faltan roles en: 2 App (falta el Aprobador).']);
});

it('exige criterios de calidad y de aceptación', function () {
    PlanProyecto::factory()->create(['proyecto_id' => $this->proyecto->id, 'criterios_aceptacion' => []]);

    expect(evaluacion($this->proyecto)[Planificacion::CRITERIOS])->toBe([false, 'Falta al menos un criterio de aceptación.']);

    PlanProyecto::query()->update(['criterios_calidad' => [], 'criterios_aceptacion' => [['descripcion' => 'Firma del sponsor.']]]);

    expect(evaluacion($this->proyecto)[Planificacion::CRITERIOS])->toBe([false, 'Falta al menos un criterio de calidad.']);
});

it('da las líneas base por aprobadas solo con la versión 1 de las tres', function () {
    LineaBase::factory()->alcance()->create(['proyecto_id' => $this->proyecto->id]);
    LineaBase::factory()->cronograma()->create(['proyecto_id' => $this->proyecto->id]);

    expect(evaluacion($this->proyecto)[Planificacion::LINEAS_BASE][0])->toBeFalse();

    LineaBase::factory()->create(['proyecto_id' => $this->proyecto->id, 'tipo' => TipoLineaBase::Costo]);

    expect(evaluacion($this->proyecto)[Planificacion::LINEAS_BASE])->toBe([true, null]);
});

describe('sincronizar', function () {
    it('completa lo que se cumple y reabre lo que deja de cumplirse, con una entrada por cambio de estado', function () {
        Planificacion::completa($this->proyecto);
        $this->entregables->sincronizar($this->proyecto);
        $this->entregables->sincronizar($this->proyecto); // idempotente

        expect(Planificacion::cuenta('portafolio.entregable.completado'))->toBe(8)
            ->and(Planificacion::entregableCompleto($this->proyecto, Planificacion::RIESGOS))->toBeTrue()
            ->and(Planificacion::entregableCompleto($this->proyecto, Planificacion::LINEAS_BASE))->toBeFalse();

        Riesgo::query()->delete();
        Comunicacion::query()->delete();
        $this->entregables->sincronizar($this->proyecto);

        expect(Planificacion::entregableCompleto($this->proyecto, Planificacion::RIESGOS))->toBeFalse()
            ->and(Planificacion::entregableCompleto($this->proyecto, Planificacion::COMUNICACIONES))->toBeFalse()
            ->and(Planificacion::cuenta('portafolio.entregable.reabierto'))->toBe(2)
            ->and(Planificacion::registro('portafolio.entregable.reabierto')->datos['motivo'])->toBeIn(['Todavía no hay riesgos registrados.', 'Todavía no hay comunicaciones en el plan.']);
    });

    it('nunca completa ni reabre el entregable de las líneas base', function () {
        foreach ([TipoLineaBase::Alcance, TipoLineaBase::Cronograma, TipoLineaBase::Costo] as $tipo) {
            LineaBase::factory()->create(['proyecto_id' => $this->proyecto->id, 'tipo' => $tipo]);
        }
        $this->entregables->sincronizar($this->proyecto);

        expect(Planificacion::entregableCompleto($this->proyecto, Planificacion::LINEAS_BASE))->toBeFalse();
    });

    it('guarda un comentario y una referencia que resumen lo que cumple el entregable', function () {
        Planificacion::completa($this->proyecto);
        $this->entregables->sincronizar($this->proyecto);
        $registro = EntregableProyecto::query()->where('proyecto_id', $this->proyecto->id)->where('clave', Planificacion::CRONOGRAMA)->first();

        expect($registro->comentario)->toBe('Cronograma con 3 actividades y 1 hito.')
            ->and($registro->referencia)->toBe(['tipo' => 'Cronograma', 'id' => $this->proyecto->id, 'descripcion' => '3 actividades, 1 hito']);
    });
});
