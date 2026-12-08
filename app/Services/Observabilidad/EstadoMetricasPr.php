<?php

namespace App\Services\Observabilidad;

/** Estado global de las métricas del PR (data-model.md §2). */
enum EstadoMetricasPr: string
{
    case Correcto = 'correcto';
    case FueraDeUmbral = 'fuera_de_umbral';
    case SinDatos = 'sin_datos';
}
