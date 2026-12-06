<?php

use App\Models\ActaConstitucion;
use App\Models\Actividad;
use App\Models\AsignacionRaci;
use App\Models\Comunicacion;
use App\Models\CostoReal;
use App\Models\ElementoAlcance;
use App\Models\EntregableProducto;
use App\Models\EntregableProyecto;
use App\Models\Incidente;
use App\Models\IndicadorKpi;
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
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 7: las relaciones de los contratos resuelven con datos reales, los de demostración
// (data-model.md → "Relaciones"; FR-027). El proyecto cerrado PRY-005 tiene datos de todas las colecciones.

beforeEach(function () {
    $this->seed([UsuariosDePruebaSeeder::class, CatalogoInicialSeeder::class, ProyectosDemostracionSeeder::class]);
});

it('relaciona el proyecto con la información de cada contrato', function () {
    $proyecto = Proyecto::query()->where('codigo', 'PRY-005')->firstOrFail();

    $esperadas = [
        'gerente' => User::class,
        'entregables' => EntregableProyecto::class,
        'mediciones' => MedicionKpi::class,
        'acta' => ActaConstitucion::class,
        'interesados' => Interesado::class,
        'plan' => PlanProyecto::class,
        'miembros' => MiembroEquipo::class,
        'elementosAlcance' => ElementoAlcance::class,
        'actividades' => Actividad::class,
        'partidas' => PartidaPresupuesto::class,
        'asignacionesRaci' => AsignacionRaci::class,
        'riesgos' => Riesgo::class,
        'comunicaciones' => Comunicacion::class,
        'lineasBase' => LineaBase::class,
        'tareas' => Tarea::class,
        'registrosHoras' => RegistroHoras::class,
        'costos' => CostoReal::class,
        'incidentes' => Incidente::class,
        'entregablesProducto' => EntregableProducto::class,
        'solicitudesCambio' => SolicitudCambio::class,
        'lecciones' => LeccionAprendida::class,
        'informeCierre' => InformeCierre::class,
    ];

    foreach ($esperadas as $relacion => $clase) {
        $valor = $proyecto->{$relacion};
        $modelos = $valor instanceof Collection ? $valor : collect([$valor]);

        expect($modelos)->not->toBeEmpty("{$relacion} está vacía")
            ->and($modelos->every(fn ($m) => $m instanceof $clase))->toBeTrue("{$relacion} no devuelve {$clase}");

        if ($clase !== User::class) {
            expect($modelos->every(fn (Model $m) => $m->getAttribute('proyecto_id') === $proyecto->id))->toBeTrue("{$relacion} mezcla proyectos");
        }
    }
});

it('relaciona cada contrato con los documentos que referencia, dentro del mismo proyecto', function () {
    /** @var list<array{0: class-string<Model>, 1: string, 2: class-string<Model>, 3: string}> $relaciones [modelo, relación, clase, campo que la indica] */
    $relaciones = [
        [ElementoAlcance::class, 'padre', ElementoAlcance::class, 'padre_id'],
        [Actividad::class, 'elementoAlcance', ElementoAlcance::class, 'elemento_alcance_id'],
        [Actividad::class, 'responsable', MiembroEquipo::class, 'responsable_miembro_id'],
        [AsignacionRaci::class, 'elementoAlcance', ElementoAlcance::class, 'elemento_alcance_id'],
        [AsignacionRaci::class, 'miembro', MiembroEquipo::class, 'miembro_id'],
        [Riesgo::class, 'responsable', MiembroEquipo::class, 'responsable_miembro_id'],
        [Comunicacion::class, 'responsable', MiembroEquipo::class, 'responsable_miembro_id'],
        [LineaBase::class, 'solicitudCambio', SolicitudCambio::class, 'solicitud_cambio_id'],
        [Tarea::class, 'actividad', Actividad::class, 'actividad_id'],
        [Tarea::class, 'elementoAlcance', ElementoAlcance::class, 'elemento_alcance_id'],
        [Tarea::class, 'responsable', MiembroEquipo::class, 'responsable_miembro_id'],
        [RegistroHoras::class, 'tarea', Tarea::class, 'tarea_id'],
        [RegistroHoras::class, 'miembro', MiembroEquipo::class, 'miembro_id'],
        [CostoReal::class, 'tarea', Tarea::class, 'tarea_id'],
        [Incidente::class, 'responsable', MiembroEquipo::class, 'responsable_miembro_id'],
        [Incidente::class, 'tarea', Tarea::class, 'tarea_id'],
        [EntregableProducto::class, 'elementoAlcance', ElementoAlcance::class, 'elemento_alcance_id'],
    ];

    foreach ($relaciones as [$modelo, $relacion, $clase, $campo]) {
        $origen = $modelo::query()->whereNotNull($campo)->firstOrFail();
        $destino = $origen->{$relacion};

        expect($destino)->toBeInstanceOf($clase, "{$modelo}::{$relacion}")
            ->and($destino->getAttribute('proyecto_id'))->toBe($origen->getAttribute('proyecto_id'), "{$modelo}::{$relacion} cruza proyectos");
    }
});

it('resuelve las relaciones opcionales que los datos de demostración dejan vacías', function () {
    $partida = PartidaPresupuesto::factory()->create();
    $actividad = Actividad::factory()->create(['proyecto_id' => $partida->proyecto_id]);
    $partida->update(['actividad_id' => $actividad->id]);
    $costo = CostoReal::factory()->create(['proyecto_id' => $partida->proyecto_id, 'partida_id' => $partida->id]);

    expect($partida->fresh()->actividad->is($actividad))->toBeTrue()
        ->and($costo->partida->is($partida))->toBeTrue();
});

it('relaciona un elemento del alcance con sus hijos y una medición con su indicador del catálogo', function () {
    $padre = ElementoAlcance::query()->whereNull('padre_id')->whereIn('_id', ElementoAlcance::query()->whereNotNull('padre_id')->pluck('padre_id'))->firstOrFail();
    $medicion = MedicionKpi::query()->firstOrFail();

    expect($padre->hijos)->not->toBeEmpty()
        ->and($padre->hijos->every(fn (ElementoAlcance $h) => $h->padre_id === $padre->id))->toBeTrue()
        ->and($medicion->definicion)->toBeInstanceOf(IndicadorKpi::class)
        ->and($medicion->definicion->clave)->toBe($medicion->indicador);
});
