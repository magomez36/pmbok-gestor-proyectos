<?php

namespace App\Services\Estado;

use InvalidArgumentException;

/**
 * Estado de una dependencia del sistema (data-model.md, EstadoDependencia).
 * Nunca contiene mensajes de excepción ni datos de conexión (FR-005).
 */
final readonly class EstadoDependencia
{
    public function __construct(
        public string $nombre,
        public string $etiqueta,
        public Disponibilidad $estado,
        public ?int $latenciaMs,
    ) {
        if ($latenciaMs !== null && $latenciaMs < 0) {
            throw new InvalidArgumentException('La latencia no puede ser negativa.');
        }
    }

    public function estaOperativa(): bool
    {
        return $this->estado === Disponibilidad::Operativa;
    }

    /**
     * @return array{nombre: string, estado: string, latencia_ms: int|null}
     */
    public function toArray(): array
    {
        return [
            'nombre' => $this->nombre,
            'estado' => $this->estado->value,
            'latencia_ms' => $this->latenciaMs,
        ];
    }
}
