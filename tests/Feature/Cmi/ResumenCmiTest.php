<?php

use App\Contracts\Indicadores\ServicioIndicadores;
use App\Models\Enums\Fase;
use App\Models\MedicionKpi;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Cmi\CuadroDeMando;
use App\Services\Cmi\FichaCmi;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Illuminate\Support\Facades\DB;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 005, historia 2: resumen de los proyectos visibles (FR-009 a FR-011, FR-014, SC-002, SC-006).

beforeEach(function () {
    $this->seed([UsuariosDePruebaSeeder::class, CatalogoInicialSeeder::class, ProyectosDemostracionSeeder::class]);
    $this->resumen = fn (string $correo) => app(CuadroDeMando::class)->para(User::query()->where('email', $correo)->firstOrFail());
    $this->codigos = fn (array $fichas) => array_map(fn (FichaCmi $f) => $f->proyecto->codigo, $fichas);
});

it('cuenta los proyectos de demostración por estado, salud y fase', function () {
    $resumen = ($this->resumen)('pmo@pmbok.local');

    expect($resumen->abiertos)->toBe(4)
        ->and($resumen->cerrados)->toBe(1)
        ->and($resumen->fichas)->toHaveCount(5)
        ->and($resumen->porSalud)->toBe(['verde' => 2, 'amarillo' => 1, 'rojo' => 1])
        ->and($resumen->porFase)->toBe(['inicio' => 1, 'planificacion' => 1, 'ejecucion' => 1, 'seguimiento_control' => 1, 'cierre' => 0]);
});

it('reparte los proyectos abiertos por gerente con su salud', function () {
    expect(($this->resumen)('pmo@pmbok.local')->porGerente)->toBe([
        ['nombre' => 'Ana Torres', 'total' => 1, 'verde' => 1, 'amarillo' => 0, 'rojo' => 0],
        ['nombre' => 'Carlos Ruiz', 'total' => 2, 'verde' => 1, 'amarillo' => 1, 'rojo' => 0],
        ['nombre' => 'Diego Paredes', 'total' => 1, 'verde' => 0, 'amarillo' => 0, 'rojo' => 1],
    ]);
});

it('no junta a dos gerentes que se llaman igual y agrupa los proyectos sin gerente', function () {
    Proyecto::query()->delete();
    User::factory()->gerente()->count(2)->create(['name' => 'Luis Vera'])->each(fn (User $g) => Proyecto::factory()->paraGerente($g)->create());
    Proyecto::factory()->count(2)->create(['gerente_id' => '0123456789abcdef01234567']);

    expect(array_map(fn (array $g) => [$g['nombre'], $g['total']], ($this->resumen)('pmo@pmbok.local')->porGerente))
        ->toBe([['Luis Vera', 1], ['Luis Vera', 1], ['Sin gerente', 2]]);
});

it('ordena los proyectos con alertas de peor a mejor salud y después por nombre', function () {
    unset($this->app[ServicioIndicadores::class]); // Zeta solo tiene una medición guardada
    $zeta = Proyecto::factory()->enFase(Fase::Ejecucion)->create(['codigo' => 'PRY-901', 'nombre' => 'Zeta']);
    MedicionKpi::factory()->for($zeta)->indicador('cpi', 0.5)->create();
    Proyecto::factory()->enPausa()->create(['codigo' => 'PRY-902', 'nombre' => 'Alfa']);

    expect(($this->codigos)(($this->resumen)('pmo@pmbok.local')->conAlertas))->toBe(['PRY-003', 'PRY-901', 'PRY-004', 'PRY-902']);
});

it('limita todas las cifras de un gerente a sus proyectos', function () {
    $resumen = ($this->resumen)('gerente1@pmbok.local');

    expect(($this->codigos)($resumen->fichas))->toEqualCanonicalizing(['PRY-001', 'PRY-004'])
        ->and($resumen->abiertos)->toBe(2)
        ->and($resumen->cerrados)->toBe(0)
        ->and($resumen->porSalud)->toBe(['verde' => 1, 'amarillo' => 1, 'rojo' => 0])
        ->and(($this->codigos)($resumen->conAlertas))->toBe(['PRY-004']);
});

it('hace el mismo número de consultas con 5 proyectos que con 45', function () {
    $contar = function () {
        DB::connection('mongodb')->flushQueryLog();
        DB::connection('mongodb')->enableQueryLog();
        ($this->resumen)('pmo@pmbok.local');

        return count(DB::connection('mongodb')->getQueryLog());
    };
    $conPocos = $contar();
    Proyecto::factory()->count(40)->create();

    expect($conPocos)->toBeGreaterThan(0)->and($contar())->toBe($conPocos);
});
