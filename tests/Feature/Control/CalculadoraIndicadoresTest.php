<?php

use App\Contracts\Indicadores\ServicioIndicadores;
use App\Models\Actividad;
use App\Models\CostoReal;
use App\Models\EntregableProducto;
use App\Models\Enums\EstadoEntregableProducto;
use App\Models\Incidente;
use App\Models\LeccionAprendida;
use App\Models\LineaBase;
use App\Models\MedicionKpi;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Riesgo;
use App\Models\SolicitudCambio;
use App\Services\Control\Indicadores\CalculadoraIndicadores;
use Carbon\CarbonImmutable;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 008: implementación de ServicioIndicadores (FR-005, SC-002; research D-06, D-09).

beforeEach(function () {
    $this->servicio = app(ServicioIndicadores::class);
    $this->hoy = CarbonImmutable::today('UTC');
});

it('está registrada en el contenedor', function () {
    expect($this->servicio)->toBeInstanceOf(CalculadoraIndicadores::class);
});

it('da a los proyectos de demostración el CPI y el SPI documentados', function () {
    $this->seed([UsuariosDePruebaSeeder::class, CatalogoInicialSeeder::class, ProyectosDemostracionSeeder::class]);
    $proyectos = Proyecto::query()->orderBy('codigo')->get();

    $portafolio = $this->servicio->kpisDePortafolio($proyectos, $this->hoy);
    $redondeado = fn (?float $valor) => $valor === null ? null : round($valor, 2);

    expect($proyectos->mapWithKeys(fn (Proyecto $p) => [$p->codigo => [
        $redondeado($portafolio->proyectos[$p->id]->cpi), $redondeado($portafolio->proyectos[$p->id]->spi),
    ]])->all())->toBe([
        'PRY-001' => [null, null], 'PRY-002' => [null, null], 'PRY-003' => [0.82, 0.93], 'PRY-004' => [0.97, 0.89], 'PRY-005' => [1.01, 1.0],
    ]);

    $vgs = collect($portafolio->proyectos)->map(fn ($kpis) => $kpis->valorGanado);
    expect($portafolio->presupuestoTotal)->toBe($vgs->sum('bac'))
        ->and($portafolio->ejecutadoTotal)->toBe($vgs->sum('ac'))
        ->and($portafolio->valorGanadoTotal)->toBe($vgs->sum('ev'))
        ->and($portafolio->cpi)->toEqualWithDelta($vgs->sum('ev') / $vgs->sum('ac'), 0.00001)
        ->and($portafolio->spi)->toEqualWithDelta($vgs->sum('ev') / $vgs->sum('pv'), 0.00001);
});

it('suma solo las horas y los costos del proyecto hasta la fecha de corte, incluida', function () {
    $proyecto = Proyecto::factory()->create();
    $tarea = ['proyecto_id' => $proyecto->id, 'tarea_id' => null, 'miembro_id' => 'x'];
    RegistroHoras::factory()->create([...$tarea, 'fecha' => $this->hoy, 'costo_centavos' => 1_000]);
    RegistroHoras::factory()->create([...$tarea, 'fecha' => $this->hoy->addDay(), 'costo_centavos' => 20_000]);
    CostoReal::factory()->create(['proyecto_id' => $proyecto->id, 'tarea_id' => null, 'fecha' => $this->hoy->subDay(), 'monto_centavos' => 300]);
    CostoReal::factory()->create(['tarea_id' => null, 'fecha' => $this->hoy, 'monto_centavos' => 4_000_000]);

    expect($this->servicio->valorGanado($proyecto, $this->hoy)->ac)->toBe(1_300)
        ->and($this->servicio->valorGanado($proyecto, $this->hoy->subDay())->ac)->toBe(300);
});

it('usa las versiones vigentes de las líneas base y el avance de las actividades', function () {
    $proyecto = Proyecto::factory()->create();
    $actividad = Actividad::factory()->pasada(5)->avance(40)->create(['proyecto_id' => $proyecto->id]);
    $foto = fn (int $valor) => ['actividades' => [['id' => $actividad->id, 'nombre' => 'A', 'inicio' => '2026-01-01', 'fin' => '2026-01-31', 'es_hito' => false, 'valor_planificado_centavos' => $valor]]];
    LineaBase::factory()->cronograma()->noVigente()->create(['proyecto_id' => $proyecto->id, 'contenido' => $foto(500_000)]);
    LineaBase::factory()->cronograma()->version(2)->create(['proyecto_id' => $proyecto->id, 'contenido' => $foto(1_000_000)]);
    LineaBase::factory()->costo()->create(['proyecto_id' => $proyecto->id, 'contenido' => ['partidas' => [], 'total_centavos' => 1_000_000]]);

    $vg = $this->servicio->valorGanado($proyecto, $this->hoy);

    expect([$vg->bac, $vg->pv, $vg->ev])->toBe([1_000_000, 1_000_000, 400_000]);
});

it('calcula los KPIs de cliente, procesos y aprendizaje', function () {
    $proyecto = Proyecto::factory()->create();
    $en = ['proyecto_id' => $proyecto->id];
    $presentado = [['presentado_en' => '2026-01-01T10:00:00Z', 'resultado' => null, 'decidido_en' => null, 'decidido_por' => null, 'motivo' => null]];
    foreach ([EstadoEntregableProducto::Aceptado, EstadoEntregableProducto::Rechazado, EstadoEntregableProducto::Presentado] as $estado) {
        EntregableProducto::factory()->create([...$en, 'elemento_alcance_id' => null, 'estado' => $estado, 'presentaciones' => $presentado]);
    }
    EntregableProducto::factory()->create([...$en, 'elemento_alcance_id' => null, 'estado' => EstadoEntregableProducto::EnTrabajo, 'presentaciones' => []]);
    MedicionKpi::factory()->create([...$en, 'indicador' => 'satisfaccion_sponsor', 'fecha_corte' => $this->hoy->subDays(9), 'valor' => 3.0]);
    MedicionKpi::factory()->create([...$en, 'indicador' => 'satisfaccion_sponsor', 'fecha_corte' => $this->hoy->subDays(2), 'valor' => 4.5]);
    MedicionKpi::factory()->create([...$en, 'indicador' => 'satisfaccion_sponsor', 'fecha_corte' => $this->hoy->addDay(), 'valor' => 1.0]);
    Incidente::factory()->create([...$en, 'reportado_por_cliente' => true, 'reportado_en' => $this->hoy->subDays(3), 'resuelto_en' => null]);
    Incidente::factory()->create([...$en, 'reportado_por_cliente' => true, 'reportado_en' => $this->hoy->subDays(3), 'resuelto_en' => $this->hoy->subDay()]);
    Incidente::factory()->create([...$en, 'reportado_por_cliente' => false, 'reportado_en' => $this->hoy->subDays(3), 'resuelto_en' => null]);
    $hito = ['es_hito' => true, ...$en, 'elemento_alcance_id' => null];
    $vence = $this->hoy->subDays(10);
    Actividad::factory()->create([...$hito, 'fin_planificado' => $vence, 'hito_cumplido_en' => $vence]);
    Actividad::factory()->create([...$hito, 'fin_planificado' => $vence, 'hito_cumplido_en' => $vence->addDay()]);
    Actividad::factory()->create([...$hito, 'fin_planificado' => $vence, 'hito_cumplido_en' => null]);
    Actividad::factory()->create([...$hito, 'fin_planificado' => $vence, 'hito_cumplido_en' => $vence->subDay()]);
    Actividad::factory()->create([...$hito, 'fin_planificado' => $this->hoy->addDays(5), 'hito_cumplido_en' => null]);
    SolicitudCambio::factory()->count(2)->aprobada()->create($en);
    SolicitudCambio::factory()->rechazada()->create($en);
    SolicitudCambio::factory()->enAnalisis()->create($en);
    Riesgo::factory()->alto()->create($en);
    Riesgo::factory()->alto()->cerrado()->create([...$en]);
    Riesgo::factory()->create([...$en, 'severidad' => 14]);
    LeccionAprendida::factory()->count(3)->create($en);
    $miembro = [...$en, 'fecha_alta' => $this->hoy->subDays(90), 'fecha_baja' => null];
    MiembroEquipo::factory()->create([...$miembro, 'capacitaciones' => [['nombre' => 'A', 'horas' => 10.0, 'fecha' => $this->hoy->subDays(5)->toDateString()]]]);
    MiembroEquipo::factory()->count(2)->create([...$miembro, 'capacitaciones' => [['nombre' => 'B', 'horas' => 40.0, 'fecha' => $this->hoy->addDays(5)->toDateString()]]]);
    MiembroEquipo::factory()->create([...$miembro, 'fecha_baja' => $this->hoy->subDay(), 'capacitaciones' => [['nombre' => 'C', 'horas' => 5.0, 'fecha' => $this->hoy->subDays(5)->toDateString()]]]);

    $kpis = $this->servicio->kpisDeProyecto($proyecto, $this->hoy);

    expect(array_diff_key($kpis->valores(), array_flip(['cpi', 'spi', 'desviacion_presupuesto', 'eac_frente_bac'])))->toBe([
        'entregables_aceptados' => 33.33,
        'satisfaccion_sponsor' => 4.5,
        'incidentes_cliente_abiertos' => 1,
        'hitos_cumplidos' => 50.0,
        'cambios_aprobados' => 2,
        'cambios_rechazados' => 1,
        'riesgos_altos_abiertos' => 1,
        'lecciones_registradas' => 3,
        'horas_capacitacion' => 3.33, // 10 h entre los 3 activos: no cuentan las de quien se fue ni las futuras
        'rotacion_equipo' => 25.0,
    ]);
});

it('no falla con un proyecto sin datos ni con un conjunto vacío', function () {
    $kpis = $this->servicio->kpisDeProyecto(Proyecto::factory()->create(), $this->hoy);
    $vacio = $this->servicio->kpisDePortafolio([], $this->hoy);

    expect(array_filter($kpis->valores(), fn ($valor) => $valor !== null && $valor !== 0))->toBe([])
        ->and([$vacio->presupuestoTotal, $vacio->cpi, $vacio->spi, $vacio->proyectos])->toBe([0, null, null, []]);
});

it('hace el mismo número de consultas con uno que con muchos proyectos', function () {
    $consultas = function (int $cuantos) {
        $proyectos = Proyecto::factory()->count($cuantos)->create();
        DB::connection('mongodb')->flushQueryLog();
        DB::connection('mongodb')->enableQueryLog();
        $this->servicio->kpisDePortafolio($proyectos, $this->hoy);

        return count(DB::connection('mongodb')->getQueryLog());
    };

    expect($consultas(8))->toBe($consultas(1));
});
