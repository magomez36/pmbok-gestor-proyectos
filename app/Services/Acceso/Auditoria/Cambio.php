<?php

namespace App\Services\Acceso\Auditoria;

/**
 * Cambio de un campo en una entrada de la bitácora (data-model.md → Cambio; contracts/auditoria.md).
 */
final readonly class Cambio
{
    public function __construct(
        public string $campo,
        public mixed $anterior,
        public mixed $nuevo,
    ) {}

    /**
     * @return array{campo: string, anterior: mixed, nuevo: mixed}
     */
    public function aArray(): array
    {
        return ['campo' => $this->campo, 'anterior' => $this->anterior, 'nuevo' => $this->nuevo];
    }
}
