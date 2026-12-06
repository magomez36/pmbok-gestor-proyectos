<?php

namespace App\Models\Enums;

/** Estado de una solicitud de cambio (data-model.md → solicitudes_cambio.estado). */
enum EstadoSolicitudCambio: string
{
    case Registrada = 'registrada';
    case EnAnalisis = 'en_analisis';
    case Aprobada = 'aprobada';
    case Rechazada = 'rechazada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Registrada => 'Registrada',
            self::EnAnalisis => 'En análisis',
            self::Aprobada => 'Aprobada',
            self::Rechazada => 'Rechazada',
        };
    }
}
