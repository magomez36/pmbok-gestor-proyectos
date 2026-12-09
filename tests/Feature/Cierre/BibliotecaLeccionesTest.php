<?php

use App\Models\Enums\DominioDesempeno;
use App\Models\Enums\Fase;
use App\Models\LeccionAprendida;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Cierre\BibliotecaLecciones;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 009, historia 5; FR-015, FR-016; research D-01.

beforeEach(function () {
    Ejecucion::fijarHora();
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->otroGerente = User::factory()->gerente()->create();
    $this->propio = Proyecto::factory()->paraGerente($this->gerente)->cerrado()->create(['codigo' => 'PRY-960', 'nombre' => 'Portal de becas']);
    $this->ajeno = Proyecto::factory()->paraGerente($this->otroGerente)->cerrado()->create(['codigo' => 'PRY-961', 'nombre' => 'Sistema de nómina']);
    $this->abierto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Cierre)->create(['codigo' => 'PRY-962']);

    $leccion = fn (Proyecto $p, array $a) => LeccionAprendida::factory()->consolidada()->create(['proyecto_id' => $p->id, 'fase' => Fase::SeguimientoControl, ...$a]);
    $leccion($this->propio, ['titulo' => 'Migrar los datos por lotes', 'descripcion' => 'La migración de datos se hizo por lotes.', 'categoria' => 'tecnica', 'es_positiva' => true, 'registrada_en' => now()->subDays(3), 'dominios' => [DominioDesempeno::TrabajoProyecto]]);
    $leccion($this->ajeno, ['titulo' => 'Demostraciones quincenales', 'descripcion' => 'Las demostraciones al usuario evitaron retrabajo.', 'categoria' => 'interesados', 'es_positiva' => true, 'registrada_en' => now()->subDay(), 'dominios' => [DominioDesempeno::Interesados]]);
    $leccion($this->ajeno, ['titulo' => 'Estimar con holgura', 'descripcion' => 'Las pruebas de migración tomaron el doble.', 'categoria' => 'gestion', 'es_positiva' => false, 'fase' => Fase::Cierre, 'registrada_en' => now()->subDays(2), 'dominios' => [DominioDesempeno::Planificacion]]);
    LeccionAprendida::factory()->create(['proyecto_id' => $this->propio->id, 'titulo' => 'Sin consolidar', 'consolidada' => false]);
    $leccion($this->abierto, ['titulo' => 'De un proyecto abierto']);

    $this->biblioteca = app(BibliotecaLecciones::class);
});

it('muestra solo las lecciones consolidadas de proyectos cerrados, de la más reciente a la más antigua', function () {
    expect($this->biblioteca->buscar([])->pluck('titulo')->all())
        ->toBe(['Demostraciones quincenales', 'Estimar con holgura', 'Migrar los datos por lotes']);
});

it('busca por texto y filtra por categoría, tipo, fase y dominio', function (array $filtros, array $titulos) {
    expect($this->biblioteca->buscar($filtros)->pluck('titulo')->all())->toBe($titulos);
})->with([
    'texto' => [['q' => 'migración'], ['Estimar con holgura', 'Migrar los datos por lotes']],
    'categoría' => [['categoria' => 'interesados'], ['Demostraciones quincenales']],
    'lo que mejorar' => [['tipo' => 'mejorar'], ['Estimar con holgura']],
    'lo que funcionó' => [['tipo' => 'funciono'], ['Demostraciones quincenales', 'Migrar los datos por lotes']],
    'fase' => [['fase' => 'cierre'], ['Estimar con holgura']],
    'dominio' => [['dominio' => 'trabajo_proyecto'], ['Migrar los datos por lotes']],
    'todo a la vez' => [['q' => 'migración', 'tipo' => 'funciono'], ['Migrar los datos por lotes']],
    'sin resultados' => [['q' => 'inexistente'], []],
]);

it('pagina de diez en diez', function () {
    LeccionAprendida::factory()->consolidada()->count(11)->create(['proyecto_id' => $this->ajeno->id]);

    $pagina = $this->biblioteca->buscar([]);

    expect($pagina->count())->toBe(10)->and($pagina->total())->toBe(14);
});

it('indica de cada lección el proyecto y si la persona puede consultarlo', function () {
    $this->actingAs($this->gerente);
    $proyectos = $this->biblioteca->proyectos($this->biblioteca->buscar([]));

    expect($proyectos[$this->propio->id])->toMatchArray(['visible' => true, 'codigo' => 'PRY-960'])
        ->and($proyectos[$this->ajeno->id]['visible'])->toBeFalse()
        ->and($proyectos[$this->ajeno->id]['anio'])->toBe((int) $this->ajeno->cerrado_en->format('Y'));
});
