<?php

namespace App\Services\Portafolio\Fases;

use Carbon\CarbonImmutable;

/**
 * Aprobación obtenida para pasar de fase, que registra el gerente (contracts/motor-fases.md; research
 * D-01; FR-017): el día en que se aprobó, quién la dio y con qué rol (sponsor, comité…) y un comentario.
 */
final readonly class AprobacionFase
{
    public function __construct(
        public CarbonImmutable $fecha,
        public string $nombre,
        public string $rol,
        public string $comentario,
    ) {}

    /** @return array{fecha: string, nombre: string, rol: string} */
    public function aArray(): array
    {
        return ['fecha' => $this->fecha->toDateString(), 'nombre' => $this->nombre, 'rol' => $this->rol];
    }
}
