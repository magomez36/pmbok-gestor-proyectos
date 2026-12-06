<?php

namespace App\Services\Portafolio\Fases;

use App\Models\DefinicionEntregable;
use App\Models\EntregableProyecto;

/** Un entregable de la fase actual de un proyecto y su estado (contracts/motor-fases.md). */
final readonly class EntregableEnFase
{
    public function __construct(
        public DefinicionEntregable $definicion,
        public ?EntregableProyecto $registro,
        public bool $completado,
    ) {}
}
