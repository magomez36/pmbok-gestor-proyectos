<?php

use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\User;
use App\Services\Portafolio\GestionProyectosService;
use Illuminate\Support\Facades\DB;
use MongoDB\BSON\UTCDateTime;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

/*
 * SC-004 sin medir tiempo (research D-23): con 1 000 proyectos, cada filtro del listado se resuelve con
 * un índice (IXSCAN) y sin ordenar en memoria. El tiempo real se mide a mano en la verificación del PR.
 */

const PROYECTOS_RENDIMIENTO = 1_000;

beforeEach(function () {
    $this->superadmin = User::factory()->superadmin()->create();
    $this->gerentes = User::factory()->gerente()->count(10)->create();
    $fases = Fase::enOrden();
    $estados = [EstadoProyecto::EnCurso, EstadoProyecto::EnCurso, EstadoProyecto::EnPausa, EstadoProyecto::Cerrado];
    $documentos = [];

    for ($i = 0; $i < PROYECTOS_RENDIMIENTO; $i++) {
        $documentos[] = [
            'codigo' => sprintf('PRY-%04d', $i),
            'nombre' => sprintf('Proyecto de prueba %04d', $i),
            'descripcion' => null,
            'gerente_id' => (string) $this->gerentes[$i % 10]->getKey(),
            'fase' => $fases[$i % 5]->value,
            'estado' => $estados[$i % 4]->value,
            'fase_iniciada_en' => new UTCDateTime(now()->subDays($i % 90)),
            'transiciones' => [],
        ];
    }

    DB::connection('mongodb')->getDatabase()->selectCollection('proyectos')->insertMany($documentos);
});

/** @return list<string> etapas del plan ganador */
function etapasDelPortafolio(array $filtros, ?User $usuario = null): array
{
    $consulta = app(GestionProyectosService::class)->consulta($usuario ?? test()->superadmin, $filtros);
    [$filtro, $opciones] = $consulta->toBase()->limit(25)->toMql()['find'];

    $resultado = DB::connection('mongodb')->getDatabase()->command([
        'explain' => ['find' => 'proyectos', 'filter' => (object) $filtro, ...array_intersect_key($opciones, array_flip(['sort', 'limit']))],
        'verbosity' => 'queryPlanner',
    ])->toArray()[0];

    $etapas = [];
    $recorrer = function ($nodo) use (&$recorrer, &$etapas) {
        $nodo = (array) $nodo;
        $etapas[] = $nodo['stage'];
        if (isset($nodo['inputStage'])) {
            $recorrer($nodo['inputStage']);
        }
        foreach ($nodo['inputStages'] ?? [] as $hijo) {
            $recorrer($hijo);
        }
    };
    $recorrer($resultado['queryPlanner']['winningPlan']['queryPlan'] ?? $resultado['queryPlanner']['winningPlan']);

    return $etapas;
}

it('resuelve cada filtro del listado con un índice y sin ordenar en memoria', function (Closure $filtros) {
    $etapas = etapasDelPortafolio($filtros());

    expect($etapas)->toContain('IXSCAN')
        ->not->toContain('COLLSCAN')
        ->not->toContain('SORT');
})->with([
    'sin filtros' => fn () => [],
    'fase' => fn () => ['fase' => 'ejecucion'],
    'estado' => fn () => ['estado' => 'en_pausa'],
    'gerente' => fn () => ['gerente' => (string) test()->gerentes[3]->getKey()],
    'texto' => fn () => ['buscar' => 'prueba 01'],
    'fase y estado' => fn () => ['fase' => 'inicio', 'estado' => 'en_curso'],
]);

it('resuelve con un índice el listado de un gerente', function () {
    expect(etapasDelPortafolio(['fase' => 'cierre'], $this->gerentes[2]))->toContain('IXSCAN')->not->toContain('COLLSCAN')->not->toContain('SORT');
});
