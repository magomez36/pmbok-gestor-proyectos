<?php

use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Policies\Cmi\ConfiguracionCmiPolicy;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 005, historia 3: cada persona ve solo lo que le corresponde (FR-014, FR-015, SC-003; research D-10).

beforeEach(function () {
    $this->gerente = User::factory()->gerente()->create();
    $this->propio = Proyecto::factory()->paraGerente($this->gerente)->create(['codigo' => 'PRY-100']);
    $this->ajeno = Proyecto::factory()->create(['codigo' => 'PRY-200', 'nombre' => 'Proyecto de otra persona']);
});

it('responde 404 al gerente con un proyecto ajeno y lo registra', function () {
    $this->actingAs($this->gerente)->get(route('cmi.proyecto', $this->ajeno))->assertNotFound()->assertDontSee('Proyecto de otra persona');

    expect(RegistroAuditoria::query()->where('accion', 'acceso.denegado')->count())->toBe(1);
});

it('responde 404 con un proyecto que no existe', function () {
    $this->actingAs($this->gerente)->get('/proyectos/0123456789abcdef01234567/cuadro-de-mando')->assertNotFound();
});

it('abre al gerente su proyecto y deja de hacerlo si se lo reasignan', function () {
    $this->actingAs($this->gerente)->get(route('cmi.proyecto', $this->propio))->assertOk();

    $this->propio->update(['gerente_id' => (string) User::factory()->gerente()->create()->getKey()]);

    $this->actingAs($this->gerente)->get(route('cmi.proyecto', $this->propio))->assertNotFound();
    $this->actingAs($this->gerente)->get(route('cmi.index'))->assertOk()->assertDontSee('PRY-100');
});

it('abre al Superadmin el cuadro de cualquier proyecto', function () {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)->get(route('cmi.proyecto', $this->propio))->assertOk();
    $this->actingAs($superadmin)->get(route('cmi.proyecto', $this->ajeno))->assertOk();
});

it('pide iniciar sesión', function () {
    $this->get(route('cmi.index'))->assertRedirect(route('login'));
    $this->get(route('cmi.proyecto', $this->propio))->assertRedirect(route('login'));
});

// Spec 010: las rutas nuevas (FR-007, FR-008, FR-010, SC-004; contracts/rutas-http.md).

dataset('rutas del proyecto', [
    'exportar PDF' => ['GET', 'cmi.proyecto.exportar', ['pdf']],
    'exportar Excel' => ['GET', 'cmi.proyecto.exportar', ['xlsx']],
    'formulario de satisfacción' => ['GET', 'cmi.satisfaccion.create', []],
    'registrar satisfacción' => ['POST', 'cmi.satisfaccion.store', []],
]);

dataset('rutas de configuración', [
    'indicadores' => ['GET', 'cmi.indicadores.index', []],
    'editar indicador' => ['GET', 'cmi.indicadores.edit', ['cpi']],
    'guardar indicador' => ['PUT', 'cmi.indicadores.update', ['cpi']],
    'catálogos' => ['GET', 'cmi.catalogos.index', []],
    'nuevo valor' => ['GET', 'cmi.catalogos.valores.create', ['tipos_costo']],
    'crear valor' => ['POST', 'cmi.catalogos.valores.store', ['tipos_costo']],
    'editar valor' => ['GET', 'cmi.catalogos.valores.edit', ['tipos_costo', 'material']],
    'guardar valor' => ['PUT', 'cmi.catalogos.valores.update', ['tipos_costo', 'material']],
]);

it('responde 404 al gerente en las rutas de un proyecto ajeno y pide sesión', function (string $metodo, string $ruta, array $mas) {
    $url = route($ruta, [$this->ajeno, ...$mas]);

    $this->call($metodo, $url)->assertRedirect(route('login'));
    $this->actingAs($this->gerente)->call($metodo, $url)->assertNotFound();
})->with('rutas del proyecto');

it('no deja al Superadmin registrar la satisfacción', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $this->get(route('cmi.satisfaccion.create', $this->propio))->assertForbidden();
    $this->post(route('cmi.satisfaccion.store', $this->propio), ['valor' => '5', 'fecha' => '2026-01-01'])->assertForbidden();
});

it('reserva la configuración al Superadmin', function (string $metodo, string $ruta, array $parametros) {
    $this->seed(CatalogoInicialSeeder::class);
    $url = route($ruta, $parametros);

    $this->call($metodo, $url)->assertRedirect(route('login'));
    $this->actingAs($this->gerente)->call($metodo, $url)->assertForbidden()->assertSee(ConfiguracionCmiPolicy::MENSAJE);
})->with('rutas de configuración');

it('solo enlaza la configuración al Superadmin', function () {
    $this->actingAs($this->gerente)->get(route('cmi.index'))->assertDontSee(route('cmi.indicadores.index'));
    $this->actingAs(User::factory()->superadmin()->create())->get(route('cmi.index'))->assertSee(route('cmi.indicadores.index'))->assertSee(route('cmi.catalogos.index'));
});

it('enlaza el cuadro desde el detalle del proyecto a quien puede verlo', function () {
    $this->actingAs($this->gerente)->get(route('proyectos.show', $this->propio))->assertOk()->assertSee('href="'.route('cmi.proyecto', $this->propio).'"', false);

    expect(trim(view('cmi.partes.enlaces-proyecto', ['proyecto' => $this->ajeno])->render()))->toBe('');
});
