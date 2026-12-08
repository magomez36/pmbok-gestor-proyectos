<?php

use App\Contracts\Indicadores\ServicioIndicadores;
use App\Models\Enums\PerspectivaCmi;
use App\Models\IndicadorKpi;
use App\Models\MedicionKpi;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Cmi\CuadroDeMando;
use App\Services\Cmi\IndicadorEvaluado;
use App\Services\Cmi\PerspectivasProyecto;
use App\Services\Control\Indicadores\CalculadoraIndicadores;
use App\Support\Fechas;
use Carbon\CarbonImmutable;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 010, historia 1: los 14 indicadores por perspectiva (FR-001 a FR-003, SC-001), con la implementación real de la 008.

beforeEach(function () {
    $this->seed([UsuariosDePruebaSeeder::class, CatalogoInicialSeeder::class, ProyectosDemostracionSeeder::class]);
    $this->proyecto = fn (string $codigo) => Proyecto::query()->where('codigo', $codigo)->firstOrFail();
    /** @return array<string, array<string, IndicadorEvaluado>> por perspectiva y clave */
    $this->evaluar = function (Proyecto $proyecto) {
        $perspectivas = app(PerspectivasProyecto::class)->de($proyecto, app(CuadroDeMando::class)->deProyecto($proyecto)->desempeno);

        return array_map(fn (array $indicadores) => array_combine(array_map(fn (IndicadorEvaluado $i) => $i->definicion->clave, $indicadores), $indicadores), $perspectivas);
    };
    $this->texto = fn (User $usuario, Proyecto $proyecto) => (string) str(html_entity_decode(strip_tags(
        $this->actingAs($usuario)->get(route('cmi.proyecto', $proyecto))->assertOk()->getContent()
    )))->remove(['●', '▲', '■'])->squish();
});

it('agrupa los 14 indicadores en las cuatro perspectivas', function () {
    $perspectivas = ($this->evaluar)(($this->proyecto)('PRY-003'));

    expect(array_map(array_keys(...), $perspectivas))->toBe([
        'financiera' => ['cpi', 'desviacion_presupuesto', 'eac_frente_bac'],
        'cliente' => ['entregables_aceptados', 'satisfaccion_sponsor', 'incidentes_cliente_abiertos'],
        'procesos' => ['spi', 'hitos_cumplidos', 'cambios_aprobados', 'cambios_rechazados', 'riesgos_altos_abiertos'],
        'aprendizaje' => ['lecciones_registradas', 'horas_capacitacion', 'rotacion_equipo'],
    ]);
});

it('usa los valores de la implementación real del servicio de indicadores', function (string $codigo) {
    expect(app(ServicioIndicadores::class))->toBeInstanceOf(CalculadoraIndicadores::class);
    $proyecto = ($this->proyecto)($codigo);
    $hoy = CarbonImmutable::parse(Fechas::ahora()->toDateString(), 'UTC');
    $esperados = app(ServicioIndicadores::class)->kpisDeProyecto($proyecto, $hoy)->valores();

    $obtenidos = array_map(fn (IndicadorEvaluado $i) => $i->valor, array_merge(...array_values(($this->evaluar)($proyecto))));

    expect($obtenidos)->toHaveCount(14)->toEqualCanonicalizing($esperados);
    foreach ($esperados as $clave => $valor) {
        expect($obtenidos[$clave])->toEqual($valor);
    }
})->with(['PRY-001', 'PRY-002', 'PRY-003', 'PRY-004', 'PRY-005']);

it('da a cada indicador el semáforo de sus umbrales y ninguno si no tiene valor', function () {
    $conDatos = ($this->evaluar)(($this->proyecto)('PRY-003'));
    $sinDatos = ($this->evaluar)(($this->proyecto)('PRY-001'));

    expect($conDatos['financiera']['cpi']->semaforo?->value)->toBe('rojo')
        ->and($conDatos['procesos']['spi']->semaforo?->value)->toBe('amarillo')
        ->and($sinDatos['financiera']['cpi']->valor)->toBeNull()
        ->and($sinDatos['financiera']['cpi']->semaforo)->toBeNull();
});

it('no incluye los indicadores inactivos', function () {
    IndicadorKpi::query()->where('clave', 'rotacion_equipo')->update(['activo' => false]);

    expect(($this->evaluar)(($this->proyecto)('PRY-003'))['aprendizaje'])->not->toHaveKey('rotacion_equipo');
});

it('toma la tendencia de las mediciones guardadas del proyecto, en orden', function () {
    $tendencia = ($this->evaluar)(($this->proyecto)('PRY-003'))['financiera']['cpi']->tendencia;

    expect(array_values($tendencia->valores))->toBe([0.95, 0.88, 0.82])->and($tendencia->direccion())->toBe('Empeora');
});

it('limita la tendencia a las últimas ocho fechas de la perspectiva', function () {
    $proyecto = Proyecto::factory()->create();
    foreach (range(1, 10) as $mes) {
        MedicionKpi::factory()->for($proyecto)->indicador('cpi', $mes / 10)->create(['fecha_corte' => sprintf('2026-%02d-01', $mes)]);
    }

    expect(array_keys(($this->evaluar)($proyecto)['financiera']['cpi']->tendencia->valores))->toBe(array_map(fn (int $mes) => sprintf('2026-%02d-01', $mes), range(3, 10)));
});

it('muestra en la pantalla las perspectivas, la meta, el semáforo y las mediciones', function () {
    $proyecto = ($this->proyecto)('PRY-003');
    $texto = ($this->texto)($proyecto->gerente, $proyecto);

    foreach (PerspectivaCmi::cases() as $perspectiva) {
        expect($texto)->toContain($perspectiva->etiqueta());
    }
    $cpi = IndicadorKpi::query()->where('clave', 'cpi')->firstOrFail();
    expect($texto)->toContain($cpi->nombre)->toContain('0,82 1,00 Semáforo rojo: Fuera del plan Empeora')->toContain('0,95 0,88 0,82');
});

it('explica los indicadores sin datos y sin tendencia', function () {
    $proyecto = ($this->proyecto)('PRY-001');

    expect(($this->texto)($proyecto->gerente, $proyecto))->toContain('Sin datos 1,00 Sin semáforo Aún no hay tendencia')
        ->toContain('Todavía no hay mediciones guardadas.');
});
