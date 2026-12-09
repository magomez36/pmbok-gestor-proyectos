<?php

namespace App\Services\Demo;

use App\Models\Proyecto;

/** Un proyecto de demostración que el usuario puede abrir, con lo que enseña (spec 012, FR-010). */
final readonly class ProyectoDeRecorrido
{
    public function __construct(
        public Proyecto $proyecto,
        public string $paraDemostrar,
    ) {}
}
