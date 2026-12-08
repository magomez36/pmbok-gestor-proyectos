<?php

use App\Models\ActaConstitucion;
use App\Models\Enums\Fase;
use App\Models\Interesado;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Portafolio\EnlacesDelProyecto;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 004, historia 6: desde el detalle del proyecto se llega al acta y al registro de interesados (FR-020;
// research D-15; T040). Usa el punto de extensión de la 003 (docs/contratos.md §8): el parcial
// inicio.partes.enlaces-proyecto pinta dos accesos en la sección "Accesos del proyecto".

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create(['codigo' => 'PRY-200']);
});

it('enlaza desde el detalle con el acta y con los interesados del proyecto', function () {
    $html = $this->actingAs($this->gerente)->get(route('proyectos.show', $this->proyecto))->assertOk()->getContent();

    expect($html)->toContain('Accesos del proyecto')
        ->and($html)->toContain('href="'.route('inicio.acta.show', $this->proyecto).'"')
        ->and($html)->toContain('href="'.route('inicio.interesados.index', $this->proyecto).'"')
        ->and($html)->toContain('Acta de constitución')
        ->and($html)->toContain('Interesados');

    $this->get(route('inicio.acta.show', $this->proyecto))->assertOk();
    $this->get(route('inicio.interesados.index', $this->proyecto))->assertOk();
});

it('dice si todavía no hay acta ni interesados', function () {
    $html = $this->actingAs($this->gerente)->get(route('proyectos.show', $this->proyecto))->assertOk()->getContent();

    expect($html)->toContain('Todavía no tiene acta: objetivo, alcance, presupuesto y aprobación del sponsor.')
        ->and($html)->toContain('Sin interesados registrados todavía.');
});

it('dice si el acta está en borrador y cuántos interesados hay, en singular', function () {
    ActaConstitucion::factory()->create(['proyecto_id' => $this->proyecto->id]);
    Interesado::factory()->create(['proyecto_id' => $this->proyecto->id]);

    $html = $this->actingAs($this->gerente)->get(route('proyectos.show', $this->proyecto))->assertOk()->getContent();

    expect($html)->toContain('En borrador, pendiente de la aprobación del sponsor.')
        ->and($html)->toContain('1 interesado registrado, con la matriz de poder e interés.');
});

it('dice si el acta está aprobada y cuántos interesados hay, en plural y solo los de este proyecto', function () {
    ActaConstitucion::factory()->aprobada()->create(['proyecto_id' => $this->proyecto->id]);
    Interesado::factory()->count(3)->create(['proyecto_id' => $this->proyecto->id]);
    Interesado::factory()->create(['proyecto_id' => Proyecto::factory()->create()->id]);

    $html = $this->actingAs($this->gerente)->get(route('proyectos.show', $this->proyecto))->assertOk()->getContent();

    expect($html)->toContain('Aprobada por el sponsor.')
        ->and($html)->toContain('3 interesados registrados, con la matriz de poder e interés.');
});

it('los muestra también al Superadmin, que solo consulta', function () {
    $superadmin = User::factory()->superadmin()->create();

    $html = $this->actingAs($superadmin)->get(route('proyectos.show', $this->proyecto))->assertOk()->getContent();

    expect($html)->toContain('href="'.route('inicio.acta.show', $this->proyecto).'"')
        ->and($html)->toContain('href="'.route('inicio.interesados.index', $this->proyecto).'"');
});

it('los mantiene en las fases siguientes, para consultar el acta y los interesados', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Ejecucion)->create();

    $html = $this->actingAs($this->gerente)->get(route('proyectos.show', $proyecto))->assertOk()->getContent();

    expect($html)->toContain('href="'.route('inicio.acta.show', $proyecto).'"');
});

it('no pinta nada para un gerente que no tiene el proyecto', function () {
    $otroGerente = User::factory()->gerente()->create();
    $this->actingAs($otroGerente);

    expect(trim(view('inicio.partes.enlaces-proyecto', ['proyecto' => $this->proyecto])->render()))->toBe('')
        ->and(app(EnlacesDelProyecto::class)->para($this->proyecto))->toBe([]);

    $this->get(route('proyectos.show', $this->proyecto))->assertNotFound();
});
