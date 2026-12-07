<?php

namespace App\Services\Observabilidad;

/**
 * Decide quién puede leer las métricas (spec 011, research D-09; FR-004).
 *
 * Con token configurado se exige el bearer token exacto (comparación en tiempo constante).
 * Sin token, la dirección se oculta en producción (falla cerrada) y queda abierta en el resto.
 */
final class AccesoMetricas
{
    public function decidir(?string $tokenPresentado): DecisionAcceso
    {
        $token = config('observabilidad.metricas.token');

        if (! is_string($token) || $token === '') {
            return app()->environment('production') ? DecisionAcceso::Oculto : DecisionAcceso::Permitido;
        }

        if ($tokenPresentado === null || ! hash_equals($token, $tokenPresentado)) {
            return DecisionAcceso::NoAutorizado;
        }

        return DecisionAcceso::Permitido;
    }
}
