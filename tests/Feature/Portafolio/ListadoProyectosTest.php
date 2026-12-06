<?php

use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\User;
use App\Support\Fechas;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historias 2 y 6: el listado del portafolio muestra a cada gerente solo sus proyectos y al
// Superadmin todos (FR-005, FR-008; contracts/rutas-http.md → "Portafolio").

beforeEach(function () {
    $this->seed([UsuariosDePruebaSeeder::class, CatalogoInicialSeeder::class, ProyectosDemostracionSeeder::class]);
    $this->usuario = fn (string $correo) => User::query()->where('email', $correo)->firstOrFail();
});

it('muestra al Superadmin todos los proyectos, por nombre', function () {
    $html = $this->actingAs(($this->usuario)('pmo@pmbok.local'))->get('/proyectos')->assertOk()->getContent();

    $nombres = Proyecto::query()->orderBy('nombre')->pluck('nombre')->all();
    $posiciones = array_map(fn (string $nombre) => mb_strpos($html, e($nombre)), $nombres);

    expect($posiciones)->each->not->toBeFalse()
        ->and($posiciones)->toBe(collect($posiciones)->sort()->values()->all())
        ->and($html)->toContain('5 proyectos')
        ->and($html)->toContain(route('proyectos.create'));
});

it('muestra a cada gerente solo sus proyectos, aunque pida los de otro', function (string $correo, array $codigos) {
    $gerente = ($this->usuario)($correo);
    $otro = User::query()->where('email', '!=', $correo)->where('rol', 'administrador')->firstOrFail();

    $html = $this->actingAs($gerente)->get('/proyectos?gerente='.$otro->getKey())->assertOk()->getContent();

    foreach (Proyecto::query()->get() as $proyecto) {
        in_array($proyecto->codigo, $codigos, true)
            ? expect($html)->toContain($proyecto->codigo)
            : expect($html)->not->toContain($proyecto->codigo);
    }
    expect($html)->not->toContain(route('proyectos.create'))
        ->and($html)->toContain('Mis proyectos');
})->with([
    'gerente1' => ['gerente1@pmbok.local', ['PRY-001', 'PRY-004']],
    'gerente2' => ['gerente2@pmbok.local', ['PRY-002', 'PRY-005']],
    'gerente3' => ['gerente3@pmbok.local', ['PRY-003']],
]);

it('muestra el estado vacío a un gerente sin proyectos', function () {
    $this->actingAs(User::factory()->gerente()->create())->get('/proyectos')
        ->assertOk()
        ->assertSeeText('Todavía no tienes proyectos asignados.');
});

it('cierra la sesión de un usuario desactivado', function () {
    $gerente = ($this->usuario)('gerente1@pmbok.local');
    $this->actingAs($gerente);
    $gerente->update(['activo' => false]);

    $this->get('/proyectos')->assertRedirect(route('login'));
    $this->assertGuest();
});

describe('filtros', function () {
    /** Códigos de la tabla, en orden. */
    function codigosDelListado(string $html): array
    {
        preg_match_all('/<th scope="row"[^>]*>\s*(PRY-\d+)\s*<\/th>/', $html, $coincidencias);

        return $coincidencias[1];
    }

    it('filtra por fase, gerente, estado y texto, y los combina', function (array $filtros, array $codigos) {
        $consulta = collect($filtros)->map(fn ($valor) => $valor instanceof Closure ? $valor() : $valor)->all();

        $html = $this->actingAs(($this->usuario)('pmo@pmbok.local'))->get(route('proyectos.index', $consulta))->assertOk()->getContent();

        expect(codigosDelListado($html))->toBe($codigos);
    })->with([
        'fase' => [['fase' => 'ejecucion'], ['PRY-003']],
        'estado' => [['estado' => 'en_pausa'], ['PRY-004']],
        'gerente' => [['gerente' => fn () => User::query()->where('email', 'gerente1@pmbok.local')->value('_id')], ['PRY-004', 'PRY-001']],
        'texto en el nombre, sin distinguir mayúsculas' => [['buscar' => 'BIBLIOTECA'], ['PRY-005']],
        'texto en el código' => [['buscar' => 'pry-00'], ['PRY-002', 'PRY-004', 'PRY-005', 'PRY-001', 'PRY-003']],
        'texto literal' => [['buscar' => '.*'], []],
        'gerente y estado' => [['gerente' => fn () => User::query()->where('email', 'gerente1@pmbok.local')->value('_id'), 'estado' => 'en_curso'], ['PRY-001']],
        'fase y texto sin resultados' => [['fase' => 'inicio', 'buscar' => 'biblioteca'], []],
    ]);

    it('muestra los días en la fase y los entregables obligatorios completos', function () {
        $this->travelTo(now()->addDays(3));

        $html = $this->actingAs(($this->usuario)('pmo@pmbok.local'))->get(route('proyectos.index'))->assertOk()->getContent();
        $pry001 = Proyecto::query()->where('codigo', 'PRY-001')->firstOrFail();
        $dias = (int) Fechas::local($pry001->fase_iniciada_en)->startOfDay()->diffInDays(Fechas::ahora()->startOfDay());

        expect($html)->toContain('Días en la fase')
            ->and($html)->toContain('Entregables obligatorios')
            ->and($html)->toMatch('/PRY-001.*?'.$dias.' días.*?1 de 2/s')
            ->and($html)->toMatch('/PRY-002.*?9 de 9/s')
            ->and($html)->toMatch('/PRY-005.*?No aplica.*?No aplica/s');
    });

    it('lee los entregables de la página con dos consultas, sin una por proyecto', function () {
        $this->actingAs(($this->usuario)('pmo@pmbok.local'));
        DB::connection('mongodb')->enableQueryLog();

        $this->get(route('proyectos.index'))->assertOk();

        $consultas = collect(DB::connection('mongodb')->getQueryLog())->pluck('query')->implode("\n");
        expect(substr_count($consultas, 'definiciones_entregables'))->toBe(1)
            ->and(substr_count($consultas, 'entregables_proyecto'))->toBe(1);
    });

    it('conserva los filtros al paginar', function () {
        Proyecto::factory()->count(26)->paraGerente(($this->usuario)('gerente3@pmbok.local'))->enFase(Fase::Inicio)->create();

        $html = $this->actingAs(($this->usuario)('pmo@pmbok.local'))->get(route('proyectos.index', ['fase' => 'inicio']))->assertOk()->getContent();

        expect($html)->toContain('27 proyectos con los filtros aplicados')
            ->and(html_entity_decode($html))->toContain('fase=inicio&page=2');
    });

    it('rechaza valores de filtro que no existen', function (array $filtros, string $campo, string $mensaje) {
        $this->actingAs(($this->usuario)('pmo@pmbok.local'))->from(route('proyectos.index'))
            ->get(route('proyectos.index', $filtros))
            ->assertRedirect(route('proyectos.index'))
            ->assertSessionHasErrors([$campo => $mensaje]);
    })->with([
        [['fase' => 'diseno'], 'fase', 'Elige una fase de la lista.'],
        [['estado' => 'borrado'], 'estado', 'Elige un estado de la lista.'],
        [['gerente' => 'nadie'], 'gerente', 'Elige un gerente de la lista.'],
        [['buscar' => str_repeat('a', 101)], 'buscar', 'El campo búsqueda no debe tener más de 100 caracteres.'],
    ]);

    it('muestra el estado vacío con "Quitar filtros" cuando no hay resultados', function () {
        $this->actingAs(($this->usuario)('pmo@pmbok.local'))->get(route('proyectos.index', ['buscar' => 'no existe']))
            ->assertOk()
            ->assertSeeText('Ningún proyecto coincide con los filtros.')
            ->assertSeeText('Quitar filtros');
    });

    it('ofrece el filtro de gerente solo al Superadmin', function (string $correo, bool $conGerente) {
        $respuesta = $this->actingAs(($this->usuario)($correo))->get(route('proyectos.index'))
            ->assertSee('<search', false)->assertSee('name="fase"', false)->assertSee('name="estado"', false);

        $conGerente ? $respuesta->assertSee('name="gerente"', false) : $respuesta->assertDontSee('name="gerente"', false);
    })->with([
        'Superadmin' => ['pmo@pmbok.local', true],
        'gerente' => ['gerente1@pmbok.local', false],
    ]);

    it('muestra al Superadmin el estado vacío con "Nuevo proyecto" cuando no hay ninguno', function () {
        Proyecto::query()->delete();

        $this->actingAs(($this->usuario)('pmo@pmbok.local'))->get(route('proyectos.index'))
            ->assertSeeText('Todavía no hay proyectos.')
            ->assertSee(route('proyectos.create'), false);
    });
});
