<?php

namespace App\Services\Calidad;

/** Un issue nuevo de SonarQube Cloud (spec 003, research D-24). El archivo va sin la clave del proyecto. */
final readonly class IssueSonar
{
    public function __construct(
        public string $severidad,
        public string $mensaje,
        public string $archivo,
        public ?int $linea,
    ) {}

    public function ubicacion(): string
    {
        return $this->linea === null ? $this->archivo : "{$this->archivo}:{$this->linea}";
    }
}
