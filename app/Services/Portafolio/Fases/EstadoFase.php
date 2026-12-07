<?php

namespace App\Services\Portafolio\Fases;

use App\Models\Enums\Fase;

/**
 * Estado de la fase actual de un proyecto: sus entregables, lo que falta y qué permite el ciclo de
 * vida (contracts/motor-fases.md). `puede*` no habla de permisos: la vista los combina con la Policy.
 */
final readonly class EstadoFase
{
    /**
     * @param  list<EntregableEnFase>  $entregables  activos de la fase, en orden
     * @param  list<EntregableEnFase>  $faltantes  obligatorios pendientes
     */
    public function __construct(
        public Fase $fase,
        public array $entregables,
        public array $faltantes,
        public bool $puedeAvanzar,
        public bool $puedeRetroceder,
        public string $resumen,
    ) {}
}
