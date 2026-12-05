<?php

namespace App\Services\Estado;

/**
 * Estado global del sistema (data-model.md, EstadoSistema.estado).
 */
enum EstadoGlobal: string
{
    case Operativo = 'operativo';
    case Degradado = 'degradado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Operativo => 'Operativo',
            self::Degradado => 'Degradado',
        };
    }

    public function codigoHttp(): int
    {
        return match ($this) {
            self::Operativo => 200,
            self::Degradado => 503,
        };
    }
}
