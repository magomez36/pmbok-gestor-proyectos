<?php

namespace App\Services\Calidad;

/**
 * Línea añadida de un diff unificado, con su número en la versión nueva del archivo.
 */
final readonly class LineaAnadida
{
    public function __construct(
        public string $archivo,
        public int $linea,
        public string $texto,
    ) {}
}
