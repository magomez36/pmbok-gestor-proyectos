<?php

namespace App\Services\Observabilidad;

/**
 * Memoria residente del proceso (spec 011, research D-11).
 *
 * Con FrankenPHP todas las peticiones se atienden en un único proceso, así que su memoria
 * residente (VmRSS) es la del contenedor, que es lo que limita Render (512 MB).
 */
final class LectorMemoria
{
    public function __construct(private readonly string $archivo = '/proc/self/status') {}

    public function residenteBytes(): int
    {
        $contenido = is_readable($this->archivo) ? (string) file_get_contents($this->archivo) : '';

        if (preg_match('/^VmRSS:\s+(\d+)\s+kB$/m', $contenido, $coincidencia) === 1) {
            return (int) $coincidencia[1] * 1024;
        }

        return memory_get_usage(true);
    }
}
