<?php

use App\Models\Catalogo;
use App\Models\LeccionAprendida;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Cmi\CatalogosService;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 010, historia 4: el Superadmin edita los cuatro catálogos de valores (FR-008, FR-011; research D-08).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->actingAs(User::factory()->superadmin()->create());
    $this->tipo = Catalogo::CATEGORIAS_LECCION;
    $this->valores = fn (?string $tipo = null) => collect(Catalogo::query()->where('tipo', $tipo ?? $this->tipo)->firstOrFail()->valores)->keyBy('clave')->all();
    $this->crear = fn (string $nombre) => $this->post(route('cmi.catalogos.valores.store', $this->tipo), ['nombre' => $nombre]);
    $this->editar = fn (string $clave, string $nombre, bool $activo = true) => $this->put(route('cmi.catalogos.valores.update', [$this->tipo, $clave]), ['nombre' => $nombre, 'activo' => $activo ? '1' : '0']);
});

it('enseña los cuatro catálogos con sus valores', function () {
    $this->get(route('cmi.catalogos.index'))->assertOk()
        ->assertSee(['Tipos de riesgo', 'Categorías de presupuesto', 'Tipos de costo', 'Técnica'])
        ->assertSee(route('cmi.catalogos.valores.edit', [$this->tipo, 'tecnica']));
    $this->get(route('cmi.catalogos.valores.create', $this->tipo))->assertOk();
    $this->get(route('cmi.catalogos.valores.edit', [$this->tipo, 'tecnica']))->assertOk()->assertSee('Técnica');
});

it('añade un valor activo con una clave propia y lo ofrece en los formularios', function () {
    ($this->crear)('  Gestión del cambio ')->assertRedirect(route('cmi.catalogos.index'))->assertSessionHasNoErrors();

    expect(($this->valores)()['gestion_del_cambio'])->toBe(['clave' => 'gestion_del_cambio', 'nombre' => 'Gestión del cambio', 'activo' => true])
        ->and(RegistroAuditoria::query()->where('accion', 'cmi.catalogo.valor_creado')->count())->toBe(1);

    $gerente = User::factory()->gerente()->create();
    $this->actingAs($gerente)->get(route('control.lecciones.create', Proyecto::factory()->paraGerente($gerente)->create()))->assertSee('Gestión del cambio');
});

it('da otra clave si la del nombre ya la usa un valor renombrado', function () {
    ($this->editar)('tecnica', 'Tecnología');
    ($this->crear)('Técnica')->assertSessionHasNoErrors();

    expect(($this->valores)())->toHaveKeys(['tecnica', 'tecnica_2'])->and(($this->valores)()['tecnica_2']['nombre'])->toBe('Técnica');
});

it('renombra sin cambiar la clave', function () {
    ($this->editar)('tecnica', 'Tecnología')->assertRedirect(route('cmi.catalogos.index'))->assertSessionHasNoErrors();

    expect(($this->valores)()['tecnica']['nombre'])->toBe('Tecnología')
        ->and(RegistroAuditoria::query()->where('accion', 'cmi.catalogo.valor_editado')->sole()->cambios)->toEqual([['campo' => 'nombre', 'anterior' => 'Técnica', 'nuevo' => 'Tecnología']]);
});

it('desactiva un valor en uso, que se sigue leyendo, y lo reactiva', function () {
    $gerente = User::factory()->gerente()->create();
    $proyecto = Proyecto::factory()->paraGerente($gerente)->create();
    LeccionAprendida::factory()->create(['proyecto_id' => $proyecto->id, 'categoria' => 'tecnica']);

    ($this->editar)('tecnica', 'Técnica', false)->assertSessionHasNoErrors();
    expect(Catalogo::claves($this->tipo))->not->toContain('tecnica');
    ($this->editar)('tecnica', 'Técnica')->assertSessionHasNoErrors();
    expect(Catalogo::claves($this->tipo))->toContain('tecnica');

    ($this->editar)('tecnica', 'Técnica', false);
    $this->actingAs($gerente)->get(route('control.lecciones.index', $proyecto))->assertSee('Técnica');
    $this->get(route('control.lecciones.create', $proyecto))->assertDontSee('Técnica');
});

it('no escribe en la bitácora si no cambia nada', function () {
    ($this->editar)('tecnica', 'Técnica')->assertSessionHasNoErrors();

    expect(RegistroAuditoria::query()->where('accion', 'cmi.catalogo.valor_editado')->count())->toBe(0);
});

it('rechaza un nombre repetido, vacío o demasiado largo', function (string $nombre) {
    $antes = ($this->valores)();
    ($this->crear)($nombre)->assertSessionHasErrors('nombre');
    ($this->editar)('gestion', $nombre)->assertSessionHasErrors('nombre');

    expect(($this->valores)())->toBe($antes);
})->with(['igual' => 'Técnica', 'sin tilde ni mayúsculas' => 'tecnica', 'vacío' => ' ', 'largo' => str_repeat('a', 61)]);

it('acepta un nombre sin letras latinas', function () {
    ($this->crear)('???')->assertSessionHasNoErrors();

    expect(($this->valores)())->toHaveKey('valor');
});

it('impide desactivar el único valor activo', function () {
    foreach (['gestion', 'equipo', 'interesados', 'calidad'] as $clave) {
        ($this->editar)($clave, ($this->valores)()[$clave]['nombre'], false)->assertSessionHasNoErrors();
    }

    ($this->editar)('tecnica', 'Técnica', false)->assertSessionHasErrors(['activo' => CatalogosService::MENSAJE_ULTIMO]);
    expect(Catalogo::claves($this->tipo))->toBe(['tecnica']);
});

it('responde 404 con un catálogo o un valor que no existe', function () {
    $this->get(route('cmi.catalogos.valores.create', 'otro'))->assertNotFound();
    $this->get(route('cmi.catalogos.valores.edit', [$this->tipo, 'otro']))->assertNotFound();
    $this->put(route('cmi.catalogos.valores.update', [$this->tipo, 'otro']), ['nombre' => 'Otro', 'activo' => '1'])->assertNotFound();
});
