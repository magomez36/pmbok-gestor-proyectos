<?php

namespace App\Services\Portafolio\Fases;

/**
 * Documento que prueba que un entregable de fase se cumplió (contracts/motor-fases.md), por ejemplo
 * `new ReferenciaEntregable('Acta de constitución', $acta->id, 'Aprobada por Rosa Vega')`.
 */
final readonly class ReferenciaEntregable
{
    public function __construct(
        public string $tipo,
        public string $id,
        public string $descripcion,
    ) {}

    /** @return array{tipo: string, id: string, descripcion: string} */
    public function aArray(): array
    {
        return ['tipo' => $this->tipo, 'id' => $this->id, 'descripcion' => $this->descripcion];
    }
}
