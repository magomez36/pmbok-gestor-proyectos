<?php

use App\Services\Acceso\Auditoria\ConsultaAuditoria;
use App\Services\Acceso\Auditoria\FiltrosAuditoria;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use MongoDB\BSON\UTCDateTime;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

/*
 * SC-005 sin medir tiempo (research D-29): con 10 000 entradas, cada consulta de la bitácora debe
 * resolverse con un índice (IXSCAN), sin recorrer la colección (COLLSCAN) ni ordenar en memoria (SORT),
 * y leyendo solo los documentos de la página. El tiempo real se mide a mano en la verificación del PR.
 */

const ENTRADAS = 10_000;
const MARGEN_DOCUMENTOS = 25;

beforeEach(function () {
    $inicio = CarbonImmutable::parse('2026-09-01', 'UTC');
    $acciones = ['acceso.sesion.iniciada', 'acceso.sesion.fallida', 'acceso.usuario.editado', 'acceso.denegado'];
    $tipos = ['Usuario', 'Proyecto', 'Riesgo', 'Tarea'];
    $documentos = [];

    for ($i = 0; $i < ENTRADAS; $i++) {
        $documentos[] = [
            'ocurrido_en' => new UTCDateTime($inicio->addMinutes($i * 13)),
            'accion' => $acciones[$i % 4],
            'descripcion_accion' => 'Acción de prueba',
            'actor_id' => $i % 5 === 0 ? null : 'usuario-'.($i % 7),
            'actor_nombre' => 'Persona '.($i % 7),
            'elemento_tipo' => $tipos[intdiv($i, 3) % 4],
            'elemento_id' => 'elemento-'.($i % 50),
            'cambios' => [],
            'datos' => [],
        ];
    }

    DB::connection('mongodb')->getMongoDB()->selectCollection('auditoria')->insertMany($documentos);
    $this->consulta = app(ConsultaAuditoria::class);
});

/** @return array{etapas: list<string>, documentos: int} */
function planDe(ConsultaAuditoria $consulta, FiltrosAuditoria $filtros): array
{
    [$filtro, $opciones] = $consulta->consulta($filtros)->toBase()->limit(25)->toMql()['find'];

    $resultado = DB::connection('mongodb')->getMongoDB()->command([
        'explain' => ['find' => 'auditoria', 'filter' => (object) $filtro, ...array_intersect_key($opciones, array_flip(['sort', 'limit']))],
        'verbosity' => 'executionStats',
    ])->toArray()[0];

    $etapas = [];
    $recorrer = function ($nodo) use (&$recorrer, &$etapas) {
        $nodo = (array) $nodo;
        $etapas[] = $nodo['stage'];
        foreach (['inputStage'] as $hijo) {
            if (isset($nodo[$hijo])) {
                $recorrer($nodo[$hijo]);
            }
        }
        foreach ($nodo['inputStages'] ?? [] as $hijo) {
            $recorrer($hijo);
        }
    };
    $recorrer($resultado['executionStats']['executionStages']);

    return ['etapas' => $etapas, 'documentos' => $resultado['executionStats']['totalDocsExamined']];
}

it('resuelve cada filtro con un índice y sin leer más que la página', function (Closure $filtros) {
    $plan = planDe($this->consulta, $filtros());

    expect($plan['etapas'])->toContain('IXSCAN')
        ->not->toContain('COLLSCAN')
        ->not->toContain('SORT')
        ->and($plan['documentos'])->toBeLessThanOrEqual(25 + MARGEN_DOCUMENTOS);
})->with([
    'sin filtros' => fn () => new FiltrosAuditoria,
    'persona' => fn () => new FiltrosAuditoria(persona: 'usuario-3'),
    'visitantes' => fn () => new FiltrosAuditoria(persona: FiltrosAuditoria::VISITANTE),
    'acción' => fn () => new FiltrosAuditoria(accion: 'acceso.usuario.editado'),
    'tipo de elemento' => fn () => new FiltrosAuditoria(tipo: 'Riesgo'),
    'fechas' => fn () => new FiltrosAuditoria(desde: CarbonImmutable::parse('2026-10-01', 'America/Guayaquil'), hasta: CarbonImmutable::parse('2026-10-15', 'America/Guayaquil')),
    'acción y fechas' => fn () => new FiltrosAuditoria(accion: 'acceso.denegado', desde: CarbonImmutable::parse('2026-10-01', 'America/Guayaquil'), hasta: CarbonImmutable::parse('2026-10-15', 'America/Guayaquil')),
]);

it('tiene las 10 000 entradas de la prueba', function () {
    expect($this->consulta->buscar(new FiltrosAuditoria)->total())->toBe(ENTRADAS);
});
