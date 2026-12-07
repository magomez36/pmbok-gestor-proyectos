<?php

use App\Models\Proyecto;
use App\Models\User;
use App\Services\Portafolio\EnlacesDelProyecto;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Contracts\View\Factory as Vistas;
use Illuminate\Support\Facades\View;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003: punto de extensión del detalle del proyecto para las specs de fase, seguimiento y CMI
// (R-1 y D-15 de la spec 004; docs/contratos.md §8). Los parciales de prueba están en Soporte/vistas/ con nombres
// de área que no existen en la aplicación, para que el test no dependa de los parciales reales de cada spec.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    View::addLocation(__DIR__.'/Soporte/vistas');
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create(['codigo' => 'PRY-777']);
});

/** Hace que el detalle consulte estas áreas en lugar de las de la aplicación. */
function usarAreasDeEnlaces(array $areas): void
{
    app()->bind(EnlacesDelProyecto::class, fn ($app) => new EnlacesDelProyecto($app->make(Vistas::class), $areas));
}

it('consulta las áreas de las fases, el seguimiento y el CMI, en el orden del ciclo de vida', function () {
    expect(EnlacesDelProyecto::AREAS)->toBe(['inicio', 'planificacion', 'ejecucion', 'control', 'cierre', 'cmi'])
        ->and(EnlacesDelProyecto::PARCIAL)->toBe('partes.enlaces-proyecto')
        ->and(app(EnlacesDelProyecto::class))->toBeInstanceOf(EnlacesDelProyecto::class);
});

it('muestra en el detalle los accesos de cada área, en el orden de las áreas y con los datos del proyecto', function () {
    usarAreasDeEnlaces(['prueba-cmi', 'area-sin-parcial', 'prueba-acta']);

    $html = $this->actingAs($this->gerente)->get(route('proyectos.show', $this->proyecto))->assertOk()->getContent();

    $panel = mb_strpos($html, 'Panel de prueba');
    $seguimiento = mb_strpos($html, 'Seguimiento de prueba');
    $acta = mb_strpos($html, 'Acta de prueba');
    expect($html)->toContain('<section aria-labelledby="titulo-accesos-proyecto"')
        ->and($html)->toContain('<h2 id="titulo-accesos-proyecto"')
        ->and($html)->toContain('Accesos del proyecto')
        ->and($html)->toContain('Acta del proyecto PRY-777.')
        ->and($html)->toContain(route('proyectos.show', $this->proyecto).'#acta-de-prueba')
        ->and($panel)->not->toBeFalse()
        ->and($panel)->toBeLessThan($seguimiento)
        ->and($seguimiento)->toBeLessThan($acta)
        ->and(substr_count($html, '<article'))->toBe(3);
});

it('va después de la fase actual y antes de los datos generales', function () {
    usarAreasDeEnlaces(['prueba-acta']);

    $html = $this->actingAs($this->gerente)->get(route('proyectos.show', $this->proyecto))->assertOk()->getContent();

    $fase = mb_strpos($html, 'id="titulo-fase"');
    $accesos = mb_strpos($html, 'id="titulo-accesos-proyecto"');
    $datos = mb_strpos($html, 'id="titulo-datos"');
    expect($fase)->toBeLessThan($accesos)
        ->and($accesos)->toBeLessThan($datos);
});

it('omite los parciales que no pintan nada para la persona con sesión', function () {
    usarAreasDeEnlaces(['prueba-solo-superadmin', 'prueba-acta']);
    $superadmin = User::factory()->superadmin()->create();

    $delGerente = $this->actingAs($this->gerente)->get(route('proyectos.show', $this->proyecto))->assertOk()->getContent();
    $delSuperadmin = $this->actingAs($superadmin)->get(route('proyectos.show', $this->proyecto))->assertOk()->getContent();

    expect($delGerente)->not->toContain('Acceso del Superadmin')
        ->and(substr_count($delGerente, '<article'))->toBe(1)
        ->and($delSuperadmin)->toContain('Acceso del Superadmin')
        ->and(substr_count($delSuperadmin, '<article'))->toBe(2);
});

it('no muestra la sección si ningún parcial pinta nada', function () {
    usarAreasDeEnlaces(['prueba-solo-superadmin']);

    $html = $this->actingAs($this->gerente)->get(route('proyectos.show', $this->proyecto))->assertOk()->getContent();

    expect($html)->not->toContain('Accesos del proyecto')
        ->and($html)->not->toContain('titulo-accesos-proyecto');
});

it('no muestra la sección si ninguna área tiene parcial', function () {
    usarAreasDeEnlaces(['area-sin-parcial', 'otra-area-sin-parcial']);

    $html = $this->actingAs($this->gerente)->get(route('proyectos.show', $this->proyecto))->assertOk()->getContent();

    expect($html)->not->toContain('Accesos del proyecto');
});

it('devuelve los bloques ya pintados, sin espacios sobrantes y en el orden de las áreas', function () {
    $this->actingAs($this->gerente);
    $enlaces = new EnlacesDelProyecto(app(Vistas::class), ['prueba-acta', 'prueba-solo-superadmin', 'prueba-cmi']);

    $bloques = $enlaces->para($this->proyecto);

    expect($bloques)->toHaveCount(2)
        ->and($bloques[0]->toHtml())->toStartWith('<li')
        ->and($bloques[0]->toHtml())->toContain('Acta de prueba')
        ->and($bloques[1]->toHtml())->toContain('Panel de prueba')
        ->and($bloques[1]->toHtml())->toEndWith('</li>');
});
