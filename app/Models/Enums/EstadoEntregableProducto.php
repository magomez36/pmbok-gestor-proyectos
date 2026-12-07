<?php

namespace App\Models\Enums;

/** Estado de un entregable al cliente (data-model.md → entregables_producto.estado). */
enum EstadoEntregableProducto: string
{
    case EnTrabajo = 'en_trabajo';
    case Presentado = 'presentado';
    case Aceptado = 'aceptado';
    case Rechazado = 'rechazado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::EnTrabajo => 'En trabajo',
            self::Presentado => 'Presentado',
            self::Aceptado => 'Aceptado',
            self::Rechazado => 'Rechazado',
        };
    }
}
