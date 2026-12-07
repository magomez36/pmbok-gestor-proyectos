<?php

use App\Models\ActaConstitucion;
use App\Models\Actividad;
use App\Models\AsignacionRaci;
use App\Models\Catalogo;
use App\Models\Comunicacion;
use App\Models\CostoReal;
use App\Models\ElementoAlcance;
use App\Models\EntregableProducto;
use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\Enums\EstadoActa;
use App\Models\Enums\EstadoEntregableProducto;
use App\Models\Enums\EstadoIncidente;
use App\Models\Enums\EstadoRiesgo;
use App\Models\Enums\EstadoSolicitudCambio;
use App\Models\Enums\EstadoTarea;
use App\Models\Enums\OrigenMedicion;
use App\Models\Enums\TipoElementoAlcance;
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
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 7: datos de prueba coherentes (contracts/modelos-y-datos-de-prueba.md; FR-029).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->proyecto = Proyecto::factory()->create();
});

it('mantiene las referencias dentro del mismo proyecto', function () {
    $horas = RegistroHoras::factory()->for($this->proyecto)->create();
    $raci = AsignacionRaci::factory()->for($this->proyecto)->create();
    $tarea = Tarea::factory()->for($this->proyecto)->create();
    $costo = CostoReal::factory()->for($this->proyecto)->create();

    expect($horas->tarea->proyecto_id)->toBe($this->proyecto->id)
        ->and($horas->miembro->proyecto_id)->toBe($this->proyecto->id)
        ->and($raci->elementoAlcance->proyecto_id)->toBe($this->proyecto->id)
        ->and($raci->miembro->proyecto_id)->toBe($this->proyecto->id)
        ->and($tarea->actividad->proyecto_id)->toBe($this->proyecto->id)
        ->and($tarea->elementoAlcance->proyecto_id)->toBe($this->proyecto->id)
        ->and($costo->tarea->proyecto_id)->toBe($this->proyecto->id)
        ->and(Proyecto::query()->count())->toBe(1);
});

it('calcula la severidad y el costo de las horas como la spec dueña', function () {
    foreach (Riesgo::factory()->count(5)->for($this->proyecto)->create() as $riesgo) {
        expect($riesgo->severidad)->toBe($riesgo->probabilidad * $riesgo->impacto)
            ->and($riesgo->probabilidad)->toBeBetween(1, 5)
            ->and($riesgo->impacto)->toBeBetween(1, 5);
    }

    foreach (RegistroHoras::factory()->count(5)->for($this->proyecto)->create() as $registro) {
        expect($registro->horas)->toBeGreaterThan(0)
            ->and($registro->costo_centavos)->toBe((int) round($registro->horas * $registro->miembro->costo_hora_centavos));
    }
});

it('usa fechas coherentes y valores dentro de su rango', function () {
    foreach (Actividad::factory()->count(5)->for($this->proyecto)->create() as $actividad) {
        expect($actividad->fin_planificado->gte($actividad->inicio_planificado))->toBeTrue()
            ->and($actividad->porcentaje_avance)->toBeBetween(0, 100);
    }

    $interesado = Interesado::factory()->for($this->proyecto)->create();
    $miembro = MiembroEquipo::factory()->for($this->proyecto)->create();

    expect($interesado->poder)->toBeBetween(1, 5)
        ->and($interesado->interes)->toBeBetween(1, 5)
        ->and($miembro->dedicacion_porcentaje)->toBeBetween(1, 100)
        ->and(Tarea::factory()->for($this->proyecto)->create()->porcentaje_avance)->toBeBetween(0, 100);
});

it('usa claves de los catálogos de valores', function () {
    expect(Catalogo::claves('tipos_riesgo'))->toContain(Riesgo::factory()->for($this->proyecto)->create()->tipo)
        ->and(Catalogo::claves('categorias_presupuesto'))->toContain(PartidaPresupuesto::factory()->for($this->proyecto)->create()->categoria)
        ->and(Catalogo::claves('tipos_costo'))->toContain(CostoReal::factory()->for($this->proyecto)->create()->tipo)
        ->and(Catalogo::claves('categorias_leccion'))->toContain(LeccionAprendida::factory()->for($this->proyecto)->create()->categoria);
});

it('guarda en cada línea base la instantánea con la forma de su tipo', function () {
    $alcance = LineaBase::factory()->for($this->proyecto)->alcance()->create();
    $cronograma = LineaBase::factory()->for($this->proyecto)->cronograma()->create();
    $costo = LineaBase::factory()->for($this->proyecto)->costo()->create();

    expect($alcance->tipo)->toBe(TipoLineaBase::Alcance)
        ->and($alcance->contenido['elementos'][0])->toHaveKeys(['id', 'codigo', 'nombre', 'tipo'])
        ->and($cronograma->contenido['actividades'][0])->toHaveKeys(['id', 'nombre', 'inicio', 'fin', 'es_hito', 'valor_planificado_centavos'])
        ->and($costo->contenido['partidas'][0])->toHaveKeys(['id', 'categoria', 'descripcion', 'monto_centavos', 'es_reserva'])
        ->and($costo->contenido['total_centavos'])->toBe(array_sum(array_map(
            fn (array $partida) => $partida['es_reserva'] ? 0 : $partida['monto_centavos'],
            $costo->contenido['partidas'],
        )))
        ->and($costo->version)->toBe(1)
        ->and($costo->vigente)->toBeTrue()
        ->and(LineaBase::factory()->for($this->proyecto)->costo()->version(2)->noVigente()->create()->vigente)->toBeFalse();
});

it('ofrece los estados documentados en el contrato', function () {
    $p = $this->proyecto;
    $padre = ElementoAlcance::factory()->for($p)->create();

    expect(ActaConstitucion::factory()->for($p)->aprobada()->create()->estado)->toBe(EstadoActa::Aprobada)
        ->and(ActaConstitucion::factory()->for(Proyecto::factory())->aprobada()->create()->aprobacion)->toHaveKeys(['aprobada_por', 'aprobada_en', 'comentario', 'registrada_por'])
        ->and(Interesado::factory()->for($p)->patrocinador()->create()->es_patrocinador)->toBeTrue()
        ->and(Interesado::factory()->for($p)->cuadrante('gestionar_de_cerca')->create())->poder->toBeGreaterThanOrEqual(4)
        ->and(Interesado::factory()->for($p)->cuadrante('monitorear')->create())->interes->toBeLessThanOrEqual(2)
        ->and(PlanProyecto::factory()->for($p)->enfoque(EnfoqueDesarrollo::Agil)->aprobado()->create())->enfoque->toBe(EnfoqueDesarrollo::Agil)
        ->and(MiembroEquipo::factory()->for($p)->dadoDeBaja()->create()->fecha_baja)->not->toBeNull()
        ->and(MiembroEquipo::factory()->for($p)->conCapacitaciones(3)->create()->capacitaciones)->toHaveCount(3)
        ->and(ElementoAlcance::factory()->for($p)->hijoDe($padre)->create())->padre_id->toBe($padre->id)
        ->and(ElementoAlcance::factory()->for($p)->historia()->create()->tipo)->toBe(TipoElementoAlcance::Historia)
        ->and(Actividad::factory()->for($p)->hito()->create())->es_hito->toBeTrue()
        ->and(Actividad::factory()->for($p)->pasada(30)->create()->fin_planificado->lt(now()))->toBeTrue()
        ->and(Actividad::factory()->for($p)->futura(30)->create()->inicio_planificado->gt(now()))->toBeTrue()
        ->and(Actividad::factory()->for($p)->avance(40)->create()->porcentaje_avance)->toBe(40)
        ->and(Riesgo::factory()->for($p)->alto()->create()->severidad)->toBeGreaterThanOrEqual(15)
        ->and(Riesgo::factory()->for($p)->materializado()->create()->estado)->toBe(EstadoRiesgo::Materializado)
        ->and(Riesgo::factory()->for($p)->cerrado()->create()->estado)->toBe(EstadoRiesgo::Cerrado)
        ->and(Tarea::factory()->for($p)->estado(EstadoTarea::Hecha)->create())->porcentaje_avance->toBe(100)
        ->and(Incidente::factory()->for($p)->delCliente()->create()->reportado_por_cliente)->toBeTrue()
        ->and(Incidente::factory()->for($p)->resuelto()->create())->estado->toBe(EstadoIncidente::Resuelto)
        ->and(EntregableProducto::factory()->for($p)->presentado()->create()->estado)->toBe(EstadoEntregableProducto::Presentado)
        ->and(EntregableProducto::factory()->for($p)->aceptado()->create()->aceptado_en)->not->toBeNull()
        ->and(EntregableProducto::factory()->for($p)->rechazado('Faltan pruebas')->create()->presentaciones[0]['motivo'])->toBe('Faltan pruebas')
        ->and(SolicitudCambio::factory()->for($p)->aprobada()->create()->decision)->not->toBeNull()
        ->and(SolicitudCambio::factory()->for($p)->rechazada()->create()->estado)->toBe(EstadoSolicitudCambio::Rechazada)
        ->and(SolicitudCambio::factory()->for($p)->enAnalisis()->create()->decision)->toBeNull()
        ->and(LeccionAprendida::factory()->for($p)->consolidada()->create()->consolidada)->toBeTrue()
        ->and(InformeCierre::factory()->for($p)->aprobado()->create()->aprobado_en)->not->toBeNull()
        ->and(MedicionKpi::factory()->for($p)->indicador('spi', 0.91)->create())->valor->toBe(0.91)
        ->and(MedicionKpi::factory()->for($p)->manual()->create()->origen)->toBe(OrigenMedicion::Manual)
        ->and(Comunicacion::factory()->for($p)->create()->interesado_ids)->not->toBeEmpty();
});
