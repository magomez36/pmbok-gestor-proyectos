<?php

namespace App\Services\Observabilidad;

/** Resultado de una métrica del PR frente a su umbral (data-model.md §2). */
enum ResultadoMetrica: string
{
    case Dentro = 'dentro';
    case Fuera = 'fuera';
    case Informativa = 'informativa';
    case NoDisponible = 'no_disponible';
}
