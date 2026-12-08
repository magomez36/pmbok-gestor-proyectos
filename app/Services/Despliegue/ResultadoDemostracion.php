<?php

namespace App\Services\Despliegue;

/**
 * Qué hizo `despliegue:demostracion` (spec 011, contracts/comandos.md).
 */
final readonly class ResultadoDemostracion
{
    private function __construct(
        public bool $aplicada,
        public string $motivo,
        public int $usuariosCreados = 0,
        public int $usuariosReparados = 0,
        public int $proyectosCreados = 0,
    ) {}

    public static function omitida(string $motivo): self
    {
        return new self(false, $motivo);
    }

    public static function aplicada(int $usuariosCreados, int $usuariosReparados, int $proyectosCreados): self
    {
        return new self(
            true,
            "usuarios creados: {$usuariosCreados}, reparados: {$usuariosReparados}; proyectos creados: {$proyectosCreados}",
            $usuariosCreados,
            $usuariosReparados,
            $proyectosCreados,
        );
    }
}
