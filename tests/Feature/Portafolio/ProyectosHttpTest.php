<?php

use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Carbon\CarbonImmutable;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 1: pantallas de alta, edición y detalle de proyectos (FR-001, FR-003, FR-006,
// FR-035; contracts/rutas-http.md → "Portafolio").

beforeEach(function () {
    $this->superadmin = User::factory()->superadmin()->create(['name' => 'Laura Méndez']);
    $this->ana = User::factory()->gerente()->create(['name' => 'Ana Torres']);
    $this->bruno = User::factory()->gerente()->create(['name' => 'Bruno Díaz']);
});

it('muestra el formulario de alta con solo los gerentes activos', function () {
    User::factory()->gerente()->desactivado()->create(['name' => 'Carla Inactiva']);

    $html = $this->actingAs($this->superadmin)->get('/proyectos/crear')->assertOk()->getContent();

    expect($html)->toContain('Nuevo proyecto')
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('name="codigo"')
        ->and($html)->toContain('name="nombre"')
        ->and($html)->toContain('name="descripcion"')
        ->and($html)->toContain('name="gerente_id"')
        ->and($html)->toContain('Ana Torres')
        ->and($html)->toContain('Bruno Díaz')
        ->and($html)->not->toContain('Carla Inactiva')
        ->and($html)->not->toContain('Laura Méndez</option>');
});

it('crea el proyecto y lleva a su detalle con un aviso', function () {
    $respuesta = $this->actingAs($this->superadmin)->post('/proyectos', [
        'codigo' => 'pry-100', 'nombre' => 'Sistema de tutorías', 'descripcion' => 'Agenda de tutorías.', 'gerente_id' => (string) $this->ana->getKey(),
    ]);

    $proyecto = Proyecto::query()->sole();
    $respuesta->assertRedirect(route('proyectos.show', $proyecto))
        ->assertSessionHas('status', 'Proyecto creado en la fase Inicio y asignado a Ana Torres.');
});

it('vuelve al formulario con los datos conservados y los errores en línea', function () {
    $this->actingAs($this->superadmin)->from('/proyectos/crear')
        ->post('/proyectos', ['codigo' => 'X', 'nombre' => 'Sistema de tutorías', 'gerente_id' => ''])
        ->assertRedirect('/proyectos/crear');

    $html = $this->actingAs($this->superadmin)->get('/proyectos/crear')->getContent();

    expect($html)->toContain('value="Sistema de tutorías"')
        ->and($html)->toContain('aria-invalid="true"')
        ->and($html)->toContain('Elige un gerente de proyecto activo.');
});

it('muestra el detalle con los datos generales y el estado', function () {
    $this->travelTo(CarbonImmutable::parse('2026-03-15 15:00', 'UTC'));
    $proyecto = Proyecto::factory()->paraGerente($this->ana)->enPausa()->create(['codigo' => 'PRY-100', 'nombre' => 'Sistema de tutorías', 'descripcion' => 'Agenda de tutorías.']);

    $html = $this->actingAs($this->superadmin)->get("/proyectos/{$proyecto->id}")->assertOk()->getContent();

    expect($html)->toContain('Sistema de tutorías')
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('PRY-100')
        ->and($html)->toContain('Agenda de tutorías.')
        ->and($html)->toContain('Ana Torres')
        ->and($html)->toContain('En pausa')
        ->and($html)->toContain('Inicio')
        ->and($html)->toContain('15/03/2026')
        ->and($html)->toContain(route('proyectos.edit', $proyecto));
});

it('muestra el detalle al gerente asignado, sin el enlace de edición', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->ana)->create();

    $this->actingAs($this->ana)->get("/proyectos/{$proyecto->id}")
        ->assertOk()
        ->assertDontSee(route('proyectos.edit', $proyecto));
});

it('muestra la edición con el código solo de lectura y el estado', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->ana)->create(['codigo' => 'PRY-100']);

    $html = $this->actingAs($this->superadmin)->get("/proyectos/{$proyecto->id}/editar")->assertOk()->getContent();

    expect($html)->toContain('PRY-100')
        ->and($html)->not->toContain('name="codigo"')
        ->and($html)->toContain('name="estado"')
        ->and($html)->toContain('En curso')
        ->and($html)->toContain('En pausa')
        ->and($html)->toContain('value="'.$this->ana->getKey().'"');
});

it('avisa en la edición si el gerente actual está desactivado y lo deja como opción', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->ana)->create();
    $this->ana->update(['activo' => false]);

    $html = $this->actingAs($this->superadmin)->get("/proyectos/{$proyecto->id}/editar")->assertOk()->getContent();

    expect($html)->toContain('Ana Torres (desactivado)')
        ->and($html)->toContain('El gerente actual, Ana Torres, tiene la cuenta desactivada.');
});

it('actualiza el proyecto y vuelve al detalle con un aviso', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->ana)->create();

    $this->actingAs($this->superadmin)->put("/proyectos/{$proyecto->id}", [
        'nombre' => 'Nombre nuevo', 'descripcion' => '', 'gerente_id' => (string) $this->bruno->getKey(), 'estado' => 'en_pausa',
    ])->assertRedirect(route('proyectos.show', $proyecto))->assertSessionHas('status', 'Proyecto actualizado.');

    expect($proyecto->refresh()->nombre)->toBe('Nombre nuevo')
        ->and($proyecto->descripcion)->toBeNull()
        ->and(RegistroAuditoria::query()->pluck('accion')->all())->toEqualCanonicalizing(['portafolio.proyecto.editado', 'portafolio.proyecto.gerente_cambiado', 'portafolio.proyecto.pausado']);
});

it('no deja crear proyectos a un gerente', function () {
    $this->actingAs($this->ana)->get('/proyectos/crear')->assertForbidden();
    $this->actingAs($this->ana)->post('/proyectos', ['codigo' => 'PRY-100', 'nombre' => 'X', 'gerente_id' => (string) $this->ana->getKey()])->assertForbidden();

    expect(Proyecto::query()->count())->toBe(0);
});

it('no deja editar a un gerente: 403 en su proyecto y 404 en uno ajeno', function () {
    $suyo = Proyecto::factory()->paraGerente($this->ana)->create(['nombre' => 'Suyo']);
    $ajeno = Proyecto::factory()->paraGerente($this->bruno)->create(['nombre' => 'Ajeno']);
    $datos = ['nombre' => 'Cambiado', 'descripcion' => '', 'gerente_id' => (string) $this->ana->getKey(), 'estado' => 'en_curso'];

    $this->actingAs($this->ana)->get("/proyectos/{$suyo->id}/editar")->assertForbidden()->assertSee('Solo el Superadmin puede cambiar los datos generales');
    $this->actingAs($this->ana)->put("/proyectos/{$suyo->id}", $datos)->assertForbidden();
    $this->actingAs($this->ana)->get("/proyectos/{$ajeno->id}/editar")->assertNotFound();
    $this->actingAs($this->ana)->put("/proyectos/{$ajeno->id}", $datos)->assertNotFound();

    expect($suyo->refresh()->nombre)->toBe('Suyo')
        ->and($ajeno->refresh()->nombre)->toBe('Ajeno');
});

it('no deja editar un proyecto cerrado', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->ana)->cerrado()->create();

    $this->actingAs($this->superadmin)->get("/proyectos/{$proyecto->id}/editar")
        ->assertForbidden()
        ->assertSee('El proyecto está cerrado: ya no admite cambios.');
});

it('responde 404 si el proyecto no existe', function (string $id) {
    $this->actingAs($this->superadmin)->get("/proyectos/{$id}")->assertNotFound();
})->with(['0123456789abcdef01234567', 'no-es-un-id']);
