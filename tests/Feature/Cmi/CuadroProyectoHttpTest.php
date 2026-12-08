<?php

use App\Contracts\Indicadores\ServicioIndicadores;
use App\Models\DefinicionEntregable;
use App\Models\Proyecto;
use App\Models\User;
use App\Support\Fechas;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 005, historia 1: pantalla del cuadro de un proyecto (FR-001 a FR-008; contracts/rutas-http.md).

beforeEach(function () {
    $this->seed([UsuariosDePruebaSeeder::class, CatalogoInicialSeeder::class, ProyectosDemostracionSeeder::class]);
    $this->proyecto = fn (string $codigo) => Proyecto::query()->where('codigo', $codigo)->firstOrFail();
    // Lo que oye un lector de pantalla (sin las formas decorativas ● ▲ ■), abierto por el gerente del proyecto.
    $this->texto = function (Proyecto $proyecto) {
        $html = $this->actingAs($proyecto->gerente)->get(route('cmi.proyecto', $proyecto))->assertOk()->getContent();

        return (string) str(html_entity_decode(strip_tags($html)))->remove(['●', '▲', '■'])->squish();
    };
});

it('muestra la salud y los índices de cada proyecto de demostración', function (string $codigo, array $contiene) {
    $texto = ($this->texto)(($this->proyecto)($codigo));

    foreach ($contiene as $fragmento) {
        expect($texto)->toContain($fragmento);
    }
})->with([
    'PRY-001 sin mediciones' => ['PRY-001', ['Semáforo verde: Sin mediciones todavía', 'Fase actual Inicio', '(CPI) Sin datos', '(SPI) Sin datos']],
    'PRY-003 con sobrecosto' => ['PRY-003', ['Semáforo rojo: Costo fuera del plan', 'Fase actual Ejecución', '(CPI) 0,82 Semáforo rojo: Fuera del plan', '(SPI) 0,93 Semáforo amarillo: En riesgo']],
    'PRY-004 con retraso' => ['PRY-004', ['Semáforo amarillo: Cronograma en riesgo', 'Proyecto en pausa', '(CPI) 0,97 Semáforo verde: Dentro del plan', '(SPI) 0,89 Semáforo amarillo: En riesgo']],
    'PRY-005 cerrado' => ['PRY-005', ['Semáforo verde: Dentro del plan', 'Cerrado el']],
]);

it('muestra los días en la fase y los entregables completos y pendientes de la fase', function () {
    $proyecto = ($this->proyecto)('PRY-003');
    $proyecto->forceFill(['fase_iniciada_en' => now()->subDay()])->save();
    $definidos = DefinicionEntregable::query()->where('fase', 'ejecucion')->where('activo', true)->get();
    $completos = $proyecto->entregables()->whereIn('clave', $definidos->pluck('clave')->all())->where('completado', true)->count();

    $texto = ($this->texto)($proyecto);

    expect($texto)->toContain('Días en la fase 1')
        ->and($texto)->toContain("Entregables completos {$completos}")
        ->and($texto)->toContain('Entregables pendientes '.($definidos->count() - $completos))
        ->and($texto)->toContain($definidos->first()->nombre);
});

it('enseña el ciclo de vida, la fecha de corte sin cambiar de día y el enlace al detalle', function () {
    unset($this->app[ServicioIndicadores::class]); // la fecha de la medición guardada; con el servicio, el corte es hoy
    $proyecto = ($this->proyecto)('PRY-003');
    $corte = $proyecto->mediciones()->where('indicador', 'cpi')->orderByDesc('fecha_corte')->firstOrFail()->fecha_corte;
    $html = $this->actingAs($proyecto->gerente)->get(route('cmi.proyecto', $proyecto))->getContent();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('Ciclo de vida de '.$proyecto->descripcionCorta())
        ->and($html)->toContain('datetime="'.$corte->format('Y-m-d').'"')
        ->and($html)->toContain('href="'.route('proyectos.show', $proyecto).'"')
        ->and($html)->toContain('href="'.route('cmi.index').'"');
});

it('muestra un proyecto cerrado con su fecha de cierre, sin días ni alertas', function () {
    $proyecto = ($this->proyecto)('PRY-005');
    $texto = ($this->texto)($proyecto);

    expect($texto)->toContain('Cerrado el '.Fechas::formatear($proyecto->cerrado_en, 'fecha'))
        ->and($texto)->not->toContain('Días en la fase')
        ->and($texto)->not->toContain('Necesita atención');
});

it('explica una fase sin entregables activos', function () {
    DefinicionEntregable::query()->where('fase', 'inicio')->update(['activo' => false]);

    expect(($this->texto)(($this->proyecto)('PRY-001')))->toContain('Esta fase no tiene entregables activos.')
        ->toContain('Entregables completos 0');
});

it('no ofrece al Superadmin ninguna acción que modifique el proyecto', function () {
    $html = $this->actingAs(User::query()->where('email', 'pmo@pmbok.local')->firstOrFail())
        ->get(route('cmi.proyecto', ($this->proyecto)('PRY-003')))->assertOk()->getContent();
    $contenido = str($html)->after('<main')->before('</main>')->value();

    expect($contenido)->not->toContain('<form')->and($contenido)->not->toContain('method="POST"');
});
