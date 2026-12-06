<?php

namespace App\Services\Acceso\Auditoria;

/** Valores que ofrecen los filtros de la bitácora, sacados de las propias entradas (research D-19). */
final readonly class OpcionesFiltroAuditoria
{
    /**
     * @param  array<string, string>  $personas  id del usuario => nombre
     * @param  array<string, string>  $acciones  código => descripción
     * @param  list<string>  $tipos
     */
    public function __construct(
        public array $personas,
        public array $acciones,
        public array $tipos,
    ) {}
}
