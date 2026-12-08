<?php

use App\Contracts\Indicadores\ServicioIndicadores;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Cmi\CuadroDeMando;
use App\Services\Cmi\FichaCmi;
use App\Support\Dinero;
use App\Support\Fechas;
use Carbon\CarbonImmutable;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Tests\Dobles\Indicadores\CasosConocidos;
use Tests\Dobles\Indicadores\ServicioIndicadoresDePrueba;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 010, historia 2: ranking de salud y presupuesto total frente al ejecutado (FR-005, FR-006; research D-04, D-05).

beforeEach(function () {
    $this->seed([UsuariosDePruebaSeeder::class, CatalogoInicialSeeder::class, ProyectosDemostracionSeeder::class]);
    $this->usuario = fn (string $correo) => User::query()->where('email', $correo)->firstOrFail();
    $this->resumen = fn (string $correo) => app(CuadroDeMando::class)->para(($this->usuario)($correo));
    $this->codigos = fn (array $fichas) => array_map(fn (FichaCmi $f) => $f->proyecto->codigo, $fichas);
});

it('ordena los abiertos de peor a mejor salud, después los que no tienen datos y al final los cerrados', function () {
    $resumen = ($this->resumen)('pmo@pmbok.local');

    expect(($this->codigos)($resumen->ranking))->toBe(['PRY-003', 'PRY-004', 'PRY-002', 'PRY-001', 'PRY-005'])
        ->and($resumen->puesto($resumen->ranking[0]))->toBe(1)
        ->and($resumen->puesto($resumen->ranking[3]))->toBe(4)
        ->and($resumen->puesto($resumen->ranking[4]))->toBeNull();
});

it('con la misma salud pone primero el índice más bajo entre CPI y SPI', function () {
    Proyecto::query()->delete();
    [$a, $b, $c] = [Proyecto::factory()->create(['nombre' => 'A', 'codigo' => 'PRY-A']), Proyecto::factory()->create(['nombre' => 'B', 'codigo' => 'PRY-B']), Proyecto::factory()->create(['nombre' => 'C', 'codigo' => 'PRY-C'])];
    $doble = new ServicioIndicadoresDePrueba;
    $doble->fijar($b, CasosConocidos::retrasado($b->id))->fijar($c, CasosConocidos::sobrecosto($c->id));
    $doble->fijar($a, CasosConocidos::enPlan($a->id));
    $otro = Proyecto::factory()->create(['nombre' => 'AA', 'codigo' => 'PRY-AA']);
    $kpis = CasosConocidos::sobrecosto($otro->id);
    $doble->fijar($otro, new $kpis(...[...get_object_vars($kpis), 'cpi' => 0.84]));
    $this->app->instance(ServicioIndicadores::class, $doble);

    expect(($this->codigos)(($this->resumen)('pmo@pmbok.local')->ranking))->toBe(['PRY-C', 'PRY-AA', 'PRY-B', 'PRY-A']);
});

it('suma el presupuesto y el ejecutado de los proyectos que ve cada persona', function (string $correo, array $codigos) {
    $proyectos = Proyecto::query()->whereIn('codigo', $codigos)->get();
    $kpis = app(ServicioIndicadores::class)->kpisDePortafolio($proyectos, CarbonImmutable::parse(Fechas::ahora()->toDateString(), 'UTC'));
    $resumen = ($this->resumen)($correo);

    expect($resumen->presupuesto)->toBe($kpis->presupuestoTotal)->toBeGreaterThan(0)
        ->and($resumen->ejecutado)->toBe($kpis->ejecutadoTotal)->toBeGreaterThan(0);
    $this->actingAs(($this->usuario)($correo))->get(route('cmi.index'))
        ->assertSee(Dinero::formatear($kpis->presupuestoTotal))->assertSee(Dinero::formatear($kpis->ejecutadoTotal));
})->with([
    'Superadmin' => ['pmo@pmbok.local', ['PRY-001', 'PRY-002', 'PRY-003', 'PRY-004', 'PRY-005']],
    'gerente' => ['gerente1@pmbok.local', ['PRY-001', 'PRY-004']],
]);

it('enseña el ranking con el puesto, el CPI y el SPI', function () {
    $html = $this->actingAs(($this->usuario)('pmo@pmbok.local'))->get(route('cmi.index'))->assertOk()->getContent();
    $filas = (string) str(html_entity_decode(strip_tags((string) str($html)->after('id="todos-titulo"')->before('</table>'))))->squish();

    expect($filas)->toMatch('/1 PRY-003.* 0,82 0,93 .*2 PRY-004.* 0,97 0,89 .*Cerrado PRY-005/u');
});

it('no divide entre cero sin presupuesto', function () {
    Proyecto::query()->delete();
    Proyecto::factory()->create();

    expect(($this->resumen)('pmo@pmbok.local')->porcentajeEjecutado())->toBeNull();
    $this->actingAs(($this->usuario)('pmo@pmbok.local'))->get(route('cmi.index'))->assertOk()->assertSee('Sin datos');
});
