<?php

namespace App\Services\Demo;

/** Una sección de la guía de uso: un objetivo del rol y sus pasos en orden (spec 012, FR-008). */
final readonly class SeccionGuia
{
    /** @param  list<PasoGuia>  $pasos */
    public function __construct(
        public string $titulo,
        public string $descripcion,
        public array $pasos,
    ) {}
}
