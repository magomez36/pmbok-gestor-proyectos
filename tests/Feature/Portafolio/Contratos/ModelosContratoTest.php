<?php

use App\Models\ActaConstitucion;
use App\Models\Actividad;
use App\Models\AsignacionRaci;
use App\Models\Comunicacion;
use App\Models\CostoReal;
use App\Models\ElementoAlcance;
use App\Models\EntregableProducto;
use App\Models\Enums\EstadoActa;
use App\Models\Enums\EstadoRiesgo;
use App\Models\Enums\EstrategiaRiesgo;
use App\Models\Enums\TipoLineaBase;
use App\Models\Incidente;
use App\Models\InformeCierre;
use App\Models\Interesado;
use App\Models\LeccionAprendida;
use App\Models\LineaBase;
use App\Models\MedicionKpi;
use App\Models\MiembroEquipo;
use App\Models\PartidaPresupuesto;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Riesgo;
use App\Models\SolicitudCambio;
use App\Models\Tarea;
use App\Models\User;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use MongoDB\BSON\UTCDateTime;
use Tests\Feature\Portafolio\Soporte\Mongo;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 7: modelos de los contratos del dominio (data-model.md; research D-15;
// FR-027, FR-030: estructura y relaciones, sin reglas de negocio).

dataset('modelos de contrato', [
    'acta de constitución' => [ActaConstitucion::class, 'actas_constitucion'],
    'interesado' => [Interesado::class, 'interesados'],
    'plan del proyecto' => [PlanProyecto::class, 'planes_proyecto'],
    'miembro del equipo' => [MiembroEquipo::class, 'miembros_equipo'],
    'elemento del alcance' => [ElementoAlcance::class, 'elementos_alcance'],
    'actividad' => [Actividad::class, 'actividades'],
    'partida de presupuesto' => [PartidaPresupuesto::class, 'partidas_presupuesto'],
    'asignación RACI' => [AsignacionRaci::class, 'asignaciones_raci'],
    'riesgo' => [Riesgo::class, 'riesgos'],
    'comunicación' => [Comunicacion::class, 'comunicaciones'],
    'línea base' => [LineaBase::class, 'lineas_base'],
    'tarea' => [Tarea::class, 'tareas'],
    'registro de horas' => [RegistroHoras::class, 'registros_horas'],
    'costo real' => [CostoReal::class, 'costos_reales'],
    'incidente' => [Incidente::class, 'incidentes'],
    'entregable al cliente' => [EntregableProducto::class, 'entregables_producto'],
    'solicitud de cambio' => [SolicitudCambio::class, 'solicitudes_cambio'],
    'lección aprendida' => [LeccionAprendida::class, 'lecciones_aprendidas'],
    'informe de cierre' => [InformeCierre::class, 'informes_cierre'],
    'medición de un indicador' => [MedicionKpi::class, 'mediciones_kpi'],
]);

it('guarda cada modelo en su colección y lo asocia a su proyecto y a su gerente', function (string $modelo, string $coleccion) {
    $gerente = User::factory()->gerente()->create();
    $proyecto = Proyecto::factory()->paraGerente($gerente)->create();

    /** @var Model&AsignadoAGerente $documento */
    $documento = $modelo::factory()->for($proyecto)->create();

    expect($documento->getTable())->toBe($coleccion)
        ->and(Mongo::contar($coleccion))->toBe(1)
        ->and($documento)->toBeInstanceOf(AsignadoAGerente::class)
        ->and($documento->proyecto_id)->toBe($proyecto->id)
        ->and($documento->proyecto->is($proyecto))->toBeTrue()
        ->and($documento->gerenteAsignadoId())->toBe((string) $gerente->getKey());
})->with('modelos de contrato');

it('crea su propio proyecto si no se le pasa uno', function (string $modelo) {
    $documento = $modelo::factory()->create();

    expect($documento->proyecto)->toBeInstanceOf(Proyecto::class);
})->with('modelos de contrato');

it('guarda los importes como enteros en centavos y las fechas como fechas', function () {
    $actividad = Actividad::factory()->create()->fresh();
    $acta = ActaConstitucion::factory()->create()->fresh();
    $documento = Mongo::documento('actividades', $actividad->id);

    expect($actividad->valor_planificado_centavos)->toBeInt()
        ->and($acta->presupuesto_preliminar_centavos)->toBeInt()
        ->and($documento['valor_planificado_centavos'])->toBeInt()
        ->and($actividad->inicio_planificado)->toBeInstanceOf(CarbonImmutable::class)
        ->and($documento['inicio_planificado'])->toBeInstanceOf(UTCDateTime::class)
        ->and($acta->estado)->toBeInstanceOf(EstadoActa::class);
});

it('convierte los enums y las listas de enums de los contratos', function () {
    $riesgo = Riesgo::factory()->create()->fresh();
    $solicitud = SolicitudCambio::factory()->create(['lineas_afectadas' => ['cronograma', 'costo']])->fresh();

    expect($riesgo->estrategia)->toBeInstanceOf(EstrategiaRiesgo::class)
        ->and($riesgo->estado)->toBeInstanceOf(EstadoRiesgo::class)
        ->and($solicitud->lineas_afectadas)->toBe([TipoLineaBase::Cronograma, TipoLineaBase::Costo])
        ->and(Mongo::documento('solicitudes_cambio', $solicitud->id)['lineas_afectadas'])->toBe(['cronograma', 'costo']);
});

it('aplica la regla de acceso del proyecto con los Gates de la 002, sin Policy propia', function () {
    $gerente = User::factory()->gerente()->create();
    $proyecto = Proyecto::factory()->paraGerente($gerente)->create();
    $otro = User::factory()->gerente()->create();
    $superadmin = User::factory()->superadmin()->create();

    foreach ([Riesgo::factory()->for($proyecto)->create(), Tarea::factory()->for($proyecto)->create(), ActaConstitucion::factory()->for($proyecto)->create()] as $recurso) {
        expect(Gate::forUser($gerente)->allows('proyecto.gestionar', $recurso))->toBeTrue()
            ->and(Gate::forUser($superadmin)->allows('proyecto.ver', $recurso))->toBeTrue()
            ->and(Gate::forUser($superadmin)->allows('proyecto.gestionar', $recurso))->toBeFalse()
            ->and(Gate::forUser($otro)->inspect('proyecto.ver', $recurso)->status())->toBe(404);
    }
});

it('relaciona el proyecto con toda su información', function () {
    $proyecto = Proyecto::factory()->create();
    ActaConstitucion::factory()->for($proyecto)->create();
    Riesgo::factory()->count(2)->for($proyecto)->create();
    InformeCierre::factory()->for($proyecto)->create();

    expect($proyecto->acta)->toBeInstanceOf(ActaConstitucion::class)
        ->and($proyecto->riesgos)->toHaveCount(2)
        ->and($proyecto->informeCierre)->toBeInstanceOf(InformeCierre::class)
        ->and($proyecto->tareas)->toHaveCount(0);
});
