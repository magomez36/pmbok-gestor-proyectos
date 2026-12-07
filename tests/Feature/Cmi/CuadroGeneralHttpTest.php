<?php

use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 005, historias 2 y 3: cuadro general (FR-009 a FR-014; contracts/rutas-http.md → "Contenido de cmi.index").

beforeEach(function () {
    $this->seed([UsuariosDePruebaSeeder::class, CatalogoInicialSeeder::class, ProyectosDemostracionSeeder::class]);
    $this->abrir = fn (string $correo, array $consulta = []) => $this->actingAs(User::query()->where('email', $correo)->firstOrFail())
        ->get(route('cmi.index', $consulta))->assertOk()->getContent();
    $this->texto = fn (string $html) => (string) str(html_entity_decode(strip_tags($html)))->squish();
    $this->tabla = fn (string $html, string $id) => (string) str($html)->after('id="'.$id.'-titulo"')->before('</table>');
});

it('resume el portafolio al Superadmin', function () {
    $html = ($this->abrir)('pmo@pmbok.local');
    $texto = ($this->texto)($html);

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($texto)->toContain('Cuadro de mando del portafolio')
        ->and($texto)->toContain('Proyectos abiertos 4')
        ->and($texto)->toContain('En verde 2')
        ->and($texto)->toContain('En amarillo 1')
        ->and($texto)->toContain('En rojo 1')
        ->and($texto)->toContain('Cerrados 1');
});

it('lista las alertas con su motivo, de peor a mejor, y enlaza cada cuadro', function () {
    $tabla = ($this->tabla)(($this->abrir)('pmo@pmbok.local'), 'alertas');

    expect(strpos($tabla, 'PRY-003'))->toBeLessThan(strpos($tabla, 'PRY-004'))
        ->and($tabla)->toContain('Costo fuera del plan')
        ->and($tabla)->toContain('Cronograma en riesgo')
        ->and($tabla)->toContain('Proyecto en pausa')
        ->and($tabla)->toContain(route('cmi.proyecto', Proyecto::query()->where('codigo', 'PRY-003')->firstOrFail()))
        ->and($tabla)->not->toContain('PRY-001');
});

it('da una tabla a cada gráfica con los mismos datos que dibuja', function (string $id, array $filas) {
    $html = ($this->abrir)('pmo@pmbok.local');
    $tabla = ($this->tabla)($html, $id);

    expect($html)->toMatch('/<div[^>]*data-grafica-cmi[^>]*data-tabla="'.$id.'"[^>]*hidden/')
        ->and(substr_count($tabla, 'data-valor'))->toBe(count($filas));
    foreach ($filas as $etiqueta => $valor) {
        expect($tabla)->toMatch('/<th scope="row">'.$etiqueta.'<\/th>\s*<td data-valor>'.$valor.'<\/td>/');
    }
})->with([
    'por fase' => ['por-fase', ['Inicio' => 1, 'Planificación' => 1, 'Ejecución' => 1, 'Seguimiento y control' => 1, 'Cierre' => 0]],
    'por gerente' => ['por-gerente', ['Ana Torres' => 1, 'Carlos Ruiz' => 2, 'Diego Paredes' => 1]],
]);

it('enseña al gerente solo sus proyectos y sin el reparto por gerente', function () {
    $html = ($this->abrir)('gerente1@pmbok.local');

    expect(($this->texto)($html))->toContain('Mi cuadro de mando')->toContain('Proyectos abiertos 2')
        ->and($html)->toContain('PRY-001')->toContain('PRY-004')
        ->and($html)->not->toContain('PRY-002')
        ->and($html)->not->toContain('PRY-003')
        ->and($html)->not->toContain('PRY-005')
        ->and($html)->not->toContain('por-gerente')
        ->and($html)->not->toContain('Diego Paredes');
});

it('pagina la lista completa y las cifras siguen contando todos', function () {
    Proyecto::factory()->count(20)->create(['nombre' => 'ZZ de relleno']);

    $primera = ($this->abrir)('pmo@pmbok.local');
    $segunda = ($this->abrir)('pmo@pmbok.local', ['page' => 2]);
    $filas = fn (string $html) => substr_count(($this->tabla)($html, 'todos'), '<th scope="row">');

    expect($filas($primera))->toBe(20)
        ->and($filas($segunda))->toBe(5)
        ->and(($this->texto)($segunda))->toContain('Proyectos abiertos 24')
        ->and($primera)->toContain(route('cmi.index').'?page=2');
});

it('lleva una página que no existe a una que sí', function (string $pagina, int $filas) {
    Proyecto::factory()->count(20)->create();

    expect(substr_count(($this->tabla)(($this->abrir)('pmo@pmbok.local', ['page' => $pagina]), 'todos'), '<th scope="row">'))->toBe($filas);
})->with(['texto' => ['abc', 20], 'negativa' => ['-3', 20], 'posterior a la última' => ['99', 5]]);

it('dice que no hay alertas cuando todo va bien', function () {
    Proyecto::query()->whereIn('codigo', ['PRY-003', 'PRY-004'])->delete();

    expect(($this->texto)(($this->abrir)('pmo@pmbok.local')))->toContain('Ningún proyecto necesita atención.');
});

it('explica qué hacer cuando no hay proyectos', function (string $correo, string $titulo, bool $puedeCrear) {
    Proyecto::query()->delete();
    $html = ($this->abrir)($correo);

    expect($html)->toContain($titulo)
        ->and(str_contains($html, route('proyectos.create')))->toBe($puedeCrear)
        ->and($html)->not->toContain('data-grafica-cmi');
})->with([
    'Superadmin' => ['pmo@pmbok.local', 'Todavía no hay proyectos en el portafolio.', true],
    'gerente' => ['gerente1@pmbok.local', 'Todavía no tienes proyectos asignados.', false],
]);

it('marca el cuadro de mando como página actual en el menú', function () {
    $menu = str(($this->abrir)('gerente1@pmbok.local'))->between('aria-label="Principal"', '</nav>')->value();

    expect($menu)->toMatch('/aria-current="page"[^>]*>\s*Cuadro de mando/');
});
