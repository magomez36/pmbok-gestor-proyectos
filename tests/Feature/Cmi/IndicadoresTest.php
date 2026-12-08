<?php

use App\Models\IndicadorKpi;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Cmi\CuadroDeMando;
use App\Services\Cmi\Semaforo;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 010, historia 3: el Superadmin cambia la meta y los umbrales (FR-007, FR-011, SC-003).

beforeEach(function () {
    $this->seed([UsuariosDePruebaSeeder::class, CatalogoInicialSeeder::class]);
    $this->actingAs(User::query()->where('email', 'pmo@pmbok.local')->firstOrFail());
    $this->indicador = fn (string $clave) => IndicadorKpi::query()->where('clave', $clave)->firstOrFail();
    $this->guardar = fn (string $clave, array $datos) => $this->from(route('cmi.indicadores.edit', $clave))->put(route('cmi.indicadores.update', $clave), $datos);
});

it('lista los 14 indicadores por perspectiva y abre cada formulario', function () {
    $this->get(route('cmi.indicadores.index'))->assertOk()->assertSeeInOrder(['Financiera', 'Cliente e interesados', 'Procesos internos', 'Aprendizaje y crecimiento']);
    foreach (IndicadorKpi::query()->get() as $indicador) {
        $this->get(route('cmi.indicadores.index'))->assertSee(route('cmi.indicadores.edit', $indicador->clave));
        $this->get(route('cmi.indicadores.edit', $indicador->clave))->assertOk()->assertSee($indicador->nombre);
    }
});

it('guarda la meta y los umbrales con el valor anterior y el nuevo en la bitácora', function () {
    ($this->guardar)('cpi', ['meta' => '1.1', 'umbral_verde' => '0.98', 'umbral_amarillo' => '0.85'])->assertRedirect(route('cmi.indicadores.index'))->assertSessionHasNoErrors();

    expect(($this->indicador)('cpi')->only(['meta', 'umbral_verde', 'umbral_amarillo']))->toBe(['meta' => 1.1, 'umbral_verde' => 0.98, 'umbral_amarillo' => 0.85]);
    expect(RegistroAuditoria::query()->where('accion', 'cmi.indicador.editado')->sole()->cambios)->toEqual([
        ['campo' => 'meta', 'anterior' => 1.0, 'nuevo' => 1.1],
        ['campo' => 'umbral_verde', 'anterior' => 0.95, 'nuevo' => 0.98],
    ]);
});

it('no escribe en la bitácora si no cambia nada', function () {
    ($this->guardar)('cpi', ['meta' => '1', 'umbral_verde' => '0.95', 'umbral_amarillo' => '0.85'])->assertSessionHasNoErrors();

    expect(RegistroAuditoria::query()->where('accion', 'cmi.indicador.editado')->count())->toBe(0);
});

it('aplica el umbral nuevo en la siguiente consulta de los cuadros y del valor ganado', function () {
    $this->seed(ProyectosDemostracionSeeder::class);
    $proyecto = Proyecto::query()->where('codigo', 'PRY-004')->firstOrFail();
    expect(app(CuadroDeMando::class)->deProyecto($proyecto)->salud->semaforo)->toBe(Semaforo::Amarillo);

    ($this->guardar)('spi', ['meta' => '1', 'umbral_verde' => '0.89', 'umbral_amarillo' => '0.8'])->assertSessionHasNoErrors();

    expect(app(CuadroDeMando::class)->deProyecto($proyecto)->salud->semaforo)->toBe(Semaforo::Verde);
    $this->get(route('cmi.proyecto', $proyecto))->assertDontSee('Cronograma en riesgo');
    $this->get(route('control.valor-ganado.show', $proyecto))->assertOk()->assertDontSee('Semáforo amarillo');
});

it('rechaza los umbrales desordenados y los números que no valen', function (string $clave, array $datos, string $campo) {
    $antes = ($this->indicador)($clave)->only(['meta', 'umbral_verde', 'umbral_amarillo']);

    ($this->guardar)($clave, $datos)->assertRedirect(route('cmi.indicadores.edit', $clave))->assertSessionHasErrors($campo);

    expect(($this->indicador)($clave)->only(['meta', 'umbral_verde', 'umbral_amarillo']))->toBe($antes);
})->with([
    'mayor es mejor y verde por debajo' => ['cpi', ['meta' => '1', 'umbral_verde' => '0.8', 'umbral_amarillo' => '0.9'], 'umbral_verde'],
    'menor es mejor y verde por encima' => ['cambios_aprobados', ['meta' => '0', 'umbral_verde' => '7', 'umbral_amarillo' => '6'], 'umbral_verde'],
    'texto' => ['cpi', ['meta' => 'uno', 'umbral_verde' => '0.95', 'umbral_amarillo' => '0.85'], 'meta'],
    'sin umbral' => ['cpi', ['meta' => '1', 'umbral_verde' => '0.95', 'umbral_amarillo' => ''], 'umbral_amarillo'],
    'tres decimales' => ['cpi', ['meta' => '1', 'umbral_verde' => '0.955', 'umbral_amarillo' => '0.85'], 'umbral_verde'],
    'negativo' => ['cpi', ['meta' => '-1', 'umbral_verde' => '0.95', 'umbral_amarillo' => '0.85'], 'meta'],
    'puntuación mayor que 5' => ['satisfaccion_sponsor', ['meta' => '6', 'umbral_verde' => '4', 'umbral_amarillo' => '3'], 'meta'],
]);

it('responde 404 con un indicador que no existe', function () {
    $this->get(route('cmi.indicadores.edit', 'otro'))->assertNotFound();
});
