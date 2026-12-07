<?php

use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Portafolio\ResumenPortafolio;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 6: la portada muestra datos reales del portafolio (FR-025, FR-026; research D-19;
// contracts/rutas-http.md → "Pantalla de inicio" y "Menú").

beforeEach(function () {
    $this->seed([UsuariosDePruebaSeeder::class, CatalogoInicialSeeder::class, ProyectosDemostracionSeeder::class]);
    $this->usuario = fn (string $correo) => User::query()->where('email', $correo)->firstOrFail();
    $this->resumen = app(ResumenPortafolio::class);
});

it('cuenta los proyectos abiertos por fase y los cerrados aparte', function () {
    expect($this->resumen->proyectosPorFase())->toBe([
        'inicio' => 1, 'planificacion' => 1, 'ejecucion' => 1, 'seguimiento_control' => 1, 'cierre' => 0,
    ])->and($this->resumen->cerrados())->toBe(1);
});

it('lista los cambios de fase más recientes primero, como mucho cinco', function () {
    Proyecto::factory()->count(3)->create();
    $reciente = Proyecto::factory()->enFase(Fase::Ejecucion)->create(['codigo' => 'PRY-900', 'fase_iniciada_en' => now()->addMinute()]);

    $recientes = $this->resumen->cambiosRecientes();

    expect($recientes)->toHaveCount(5)
        ->and($recientes->first()->is($reciente))->toBeTrue()
        ->and($recientes->first()->relationLoaded('gerente'))->toBeTrue();
});

it('cuenta el cierre como el cambio de fase más reciente', function () {
    $cerrado = Proyecto::factory()->cerrado()->create(['codigo' => 'PRY-901', 'fase_iniciada_en' => now()->subYear(), 'cerrado_en' => now()->addMinute()]);

    $recientes = $this->resumen->cambiosRecientes();

    expect($recientes->first()->is($cerrado))->toBeTrue()
        ->and($recientes)->toHaveCount(5)
        ->and($recientes->pluck('id')->unique())->toHaveCount(5);
});

it('muestra al Superadmin el portafolio por fase y los cambios recientes con enlace', function () {
    $html = $this->actingAs(($this->usuario)('pmo@pmbok.local'))->get('/')->assertOk()->getContent();
    $pry003 = Proyecto::query()->where('codigo', 'PRY-003')->firstOrFail();

    expect($html)->toContain('Portafolio de proyectos')
        ->and($html)->toMatch('/Ejecución.*?<dd[^>]*>\s*1\s*<\/dd>/s')
        ->and($html)->toMatch('/Cerrados.*?<dd[^>]*>\s*1\s*<\/dd>/s')
        ->and($html)->toContain('Cambios de fase recientes')
        ->and($html)->toContain(route('proyectos.show', $pry003))
        ->and($html)->toContain('Diego Paredes')
        ->and($html)->toContain('href="'.route('proyectos.index').'"')
        ->and($html)->toContain('href="'.route('entregables.index').'"')
        ->and($html)->toContain('El cuadro de mando aún no tiene datos.')
        ->and(substr_count($html, 'Próximamente'))->toBe(1);
});

it('muestra al gerente solo sus proyectos con la fase y qué falta', function () {
    $html = $this->actingAs(($this->usuario)('gerente1@pmbok.local'))->get('/')->assertOk()->getContent();

    expect($html)->toContain('PRY-001')
        ->and($html)->toContain('PRY-004')
        ->and($html)->not->toContain('PRY-002')
        ->and($html)->not->toContain('PRY-003')
        ->and($html)->toContain('Falta 1 entregable obligatorio: Acta de constitución aprobada por el sponsor')
        ->and($html)->toContain('Proyecto en pausa')
        ->and($html)->toContain(route('proyectos.show', Proyecto::query()->where('codigo', 'PRY-001')->firstOrFail()))
        ->and($html)->not->toContain('Todavía no tienes proyectos asignados.')
        ->and($html)->not->toContain(route('entregables.index'));
});

it('pone en el menú los enlaces del portafolio según el rol', function (string $correo, array $presentes, array $ausentes) {
    $html = $this->actingAs(($this->usuario)($correo))->get(route('proyectos.index'))->assertOk()->getContent();
    $menu = str($html)->between('aria-label="Principal"', '</nav>')->value();

    expect($menu)->toContain('aria-current="page"');
    foreach ($presentes as $texto) {
        expect($menu)->toContain('>'.$texto.'<');
    }
    foreach ($ausentes as $texto) {
        expect($menu)->not->toContain($texto);
    }
})->with([
    'Superadmin' => ['pmo@pmbok.local', ['Portafolio', 'Entregables por fase'], ['Mis proyectos']],
    'gerente' => ['gerente1@pmbok.local', ['Mis proyectos'], ['Entregables por fase', '>Portafolio<']],
]);
