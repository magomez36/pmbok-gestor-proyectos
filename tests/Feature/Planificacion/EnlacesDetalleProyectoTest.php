<?php

use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Planificacion\AprobacionPlanificacion;
use App\Services\Planificacion\EntregablesPlanificacion;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 10: desde el detalle del proyecto se llega al resumen de la planificación con su estado (FR-032;
// research D-17). Usa el punto de extensión de la 003 (docs/contratos.md §8) sin tocar la vista de detalle.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
});

it('enlaza desde el detalle con el resumen de la planificación', function () {
    $html = $this->actingAs($this->gerente)->get(route('proyectos.show', $this->proyecto))->assertOk()->getContent();

    expect($html)->toContain('Accesos del proyecto')
        ->and($html)->toContain('href="'.route('planificacion.resumen', $this->proyecto).'"')
        ->and($html)->toContain('Enfoque, alcance, cronograma, presupuesto, equipo, riesgos y líneas base.');

    $this->get(route('planificacion.resumen', $this->proyecto))->assertOk();
});

it('dice cuántos entregables de la Planificación están completos', function () {
    Planificacion::completa($this->proyecto);
    Auth::login($this->gerente);
    app(EntregablesPlanificacion::class)->sincronizar($this->proyecto);

    $this->actingAs($this->gerente)->get(route('proyectos.show', $this->proyecto))
        ->assertOk()
        ->assertSeeText('8 de 9 entregables de la Planificación completos.');
});

it('dice cuándo se aprobaron las líneas base', function () {
    Planificacion::completa($this->proyecto);
    Auth::login($this->gerente);
    app(EntregablesPlanificacion::class)->sincronizar($this->proyecto);
    app(AprobacionPlanificacion::class)->aprobar($this->proyecto);

    $this->actingAs($this->gerente)->get(route('proyectos.show', $this->proyecto))
        ->assertOk()
        ->assertSeeText('Líneas base aprobadas el');
});

it('la ve el Superadmin y no otro gerente', function () {
    $this->actingAs(User::factory()->superadmin()->create())->get(route('proyectos.show', $this->proyecto))
        ->assertOk()
        ->assertSee(route('planificacion.resumen', $this->proyecto), false);

    $this->actingAs(User::factory()->gerente()->create())->get(route('proyectos.show', $this->proyecto))->assertNotFound();
    expect(view('planificacion.partes.enlaces-proyecto', ['proyecto' => $this->proyecto])->render())->not->toContain('Planificación');
});
