<?php

namespace App\Services\Observabilidad;

/**
 * Resultado de la autorización de GET /metrics (contracts/metricas-http.md → "Autorización").
 */
enum DecisionAcceso
{
    /** 200 con las métricas. */
    case Permitido;

    /** 401 sin datos, con WWW-Authenticate. */
    case NoAutorizado;

    /** 404: en producción sin token configurado la dirección no existe. */
    case Oculto;
}
