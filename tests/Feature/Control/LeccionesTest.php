<?php

use App\Models\Enums\DominioDesempeno;
use App\Models\Enums\Fase;
use App\Models\LeccionAprendida;
use App\Models\RegistroAuditoria;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Control\Soporte\Escenario;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 008, historia 5: lecciones aprendidas en curso (FR-014, FR-015).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->e = new Escenario;
    $this->actingAs($this->e->gerente);
    $this->datos = ['titulo' => 'Ensayar la migración', 'descripcion' => 'Evitó un fallo.', 'categoria' => 'tecnica', 'es_positiva' => '1', 'recomendacion' => 'Repetirlo.', 'dominios' => ['equipo', 'medicion']];
});

it('registra la lección con la fase actual y completa el entregable', function () {
    $this->get(route('control.lecciones.index', $this->e->proyecto))->assertOk()->assertSee('Todavía no hay lecciones aprendidas.');
    $this->get(route('control.lecciones.create', $this->e->proyecto))->assertOk();
    $this->post(route('control.lecciones.store', $this->e->proyecto), $this->datos)->assertRedirect(route('control.lecciones.index', $this->e->proyecto));

    $leccion = LeccionAprendida::query()->sole();
    expect([$leccion->fase, $leccion->es_positiva, $leccion->consolidada, $leccion->dominios])->toBe([Fase::SeguimientoControl, true, false, [DominioDesempeno::Equipo, DominioDesempeno::Medicion]])
        ->and($leccion->registrada_por['nombre'])->toBe($this->e->gerente->name)
        ->and($this->e->entregable('control.lecciones_en_curso'))->toBeTrue()
        ->and(RegistroAuditoria::query()->where('accion', 'control.leccion.registrada')->count())->toBe(1);
    $this->get(route('control.lecciones.index', $this->e->proyecto))->assertSee('Ensayar la migración')->assertSee('Técnica')->assertSee('Repetirlo.');
});

it('corrige una lección sin cambiar su autor ni su fase', function () {
    $leccion = LeccionAprendida::factory()->create(['proyecto_id' => $this->e->proyecto->id, 'fase' => Fase::Ejecucion]);

    $this->get(route('control.lecciones.edit', [$this->e->proyecto, $leccion->id]))->assertOk()->assertSee($leccion->titulo);
    $this->put(route('control.lecciones.update', [$this->e->proyecto, $leccion->id]), [...$this->datos, 'es_positiva' => '0'])->assertSessionHasNoErrors();

    expect($leccion->fresh()->titulo)->toBe('Ensayar la migración')
        ->and($leccion->fresh()->es_positiva)->toBeFalse()
        ->and($leccion->fresh()->fase)->toBe(Fase::Ejecucion)
        ->and($leccion->fresh()->registrada_por)->toBe($leccion->registrada_por)
        ->and(RegistroAuditoria::query()->where('accion', 'control.leccion.editada')->count())->toBe(1);
});

it('no deja editar una lección consolidada', function () {
    $leccion = LeccionAprendida::factory()->consolidada()->create(['proyecto_id' => $this->e->proyecto->id]);

    $this->get(route('control.lecciones.edit', [$this->e->proyecto, $leccion->id]))->assertRedirect(route('control.lecciones.index', $this->e->proyecto))->assertSessionHasErrors('leccion');
    $this->put(route('control.lecciones.update', [$this->e->proyecto, $leccion->id]), $this->datos)->assertSessionHasErrors('leccion');
    expect($leccion->fresh()->titulo)->toBe($leccion->titulo);
});

it('valida los campos', function () {
    $this->post(route('control.lecciones.store', $this->e->proyecto), ['categoria' => 'otra', 'dominios' => ['x']])
        ->assertSessionHasErrors(['titulo', 'descripcion', 'categoria', 'es_positiva', 'recomendacion', 'dominios.0']);
});
