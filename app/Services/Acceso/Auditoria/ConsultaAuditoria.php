<?php

namespace App\Services\Acceso\Auditoria;

use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Consulta de la bitácora para el Superadmin (spec 002, historia 5; FR-028, SC-005; research D-19, D-29).
 * Cada filtro, combinado con el orden por fecha, usa un índice de data-model.md.
 */
class ConsultaAuditoria
{
    public const POR_PAGINA = 25;

    /**
     * @return LengthAwarePaginator<int, RegistroAuditoria>
     */
    public function buscar(FiltrosAuditoria $filtros, int $porPagina = self::POR_PAGINA): LengthAwarePaginator
    {
        return $this->consulta($filtros)->paginate($porPagina)->withQueryString();
    }

    /**
     * La consulta construida, sin paginar. Pública para poder explicarla en el test de índices (research D-29).
     *
     * @return Builder<RegistroAuditoria>
     */
    public function consulta(FiltrosAuditoria $filtros): Builder
    {
        $consulta = RegistroAuditoria::query()->orderByDesc('ocurrido_en');

        if ($filtros->persona === FiltrosAuditoria::VISITANTE) {
            $consulta->whereNull('actor_id');
        } elseif ($filtros->persona !== null) {
            $consulta->where('actor_id', $filtros->persona);
        }

        if ($filtros->accion !== null) {
            $consulta->where('accion', $filtros->accion);
        }

        if ($filtros->tipo !== null) {
            $consulta->where('elemento_tipo', $filtros->tipo);
        }

        if ($filtros->desde !== null) {
            $consulta->where('ocurrido_en', '>=', $filtros->desde->startOfDay()->utc());
        }

        if ($filtros->hasta !== null) {
            $consulta->where('ocurrido_en', '<=', $filtros->hasta->endOfDay()->utc());
        }

        return $consulta;
    }

    public function opcionesDeFiltro(): OpcionesFiltroAuditoria
    {
        $coleccion = RegistroAuditoria::query()->getConnection()->getCollection('auditoria');

        /** @var list<string> $actores */
        $actores = array_values(array_filter($coleccion->distinct('actor_id'), 'is_string'));
        $personas = User::query()->whereIn('_id', $actores)->orderBy('name')->get()
            ->mapWithKeys(fn (User $usuario) => [(string) $usuario->getKey() => $usuario->name])->all();

        $acciones = [];
        foreach ($coleccion->distinct('accion') as $codigo) {
            if (is_string($codigo)) {
                $acciones[$codigo] = (string) RegistroAuditoria::query()->where('accion', $codigo)->orderByDesc('ocurrido_en')->value('descripcion_accion');
            }
        }
        ksort($acciones);

        /** @var list<string> $tipos */
        $tipos = array_values(array_filter($coleccion->distinct('elemento_tipo'), 'is_string'));
        sort($tipos);

        return new OpcionesFiltroAuditoria($personas, $acciones, $tipos);
    }
}
