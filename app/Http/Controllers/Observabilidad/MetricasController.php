<?php

namespace App\Http\Controllers\Observabilidad;

use App\Http\Controllers\Controller;
use App\Services\Observabilidad\AccesoMetricas;
use App\Services\Observabilidad\DecisionAcceso;
use App\Services\Observabilidad\RegistroMetricas;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Prometheus\RenderTextFormat;
use Throwable;

/**
 * GET /metrics (spec 011, contracts/metricas-http.md). Controlador delgado: la autorización está en
 * AccesoMetricas y las métricas en RegistroMetricas.
 */
class MetricasController extends Controller
{
    public function __invoke(Request $request, AccesoMetricas $acceso, RegistroMetricas $registro): Response
    {
        return match ($acceso->decidir($request->bearerToken())) {
            DecisionAcceso::Oculto => abort(404),
            DecisionAcceso::NoAutorizado => response('', 401, ['WWW-Authenticate' => 'Bearer realm="metricas"']),
            DecisionAcceso::Permitido => $this->metricas($registro),
        };
    }

    private function metricas(RegistroMetricas $registro): Response
    {
        try {
            $texto = $registro->exponer();
        } catch (Throwable $error) {
            Log::warning('No se pudieron leer las métricas.', ['error' => $error->getMessage()]);

            return response('', 503);
        }

        return response($texto, 200, [
            'Content-Type' => RenderTextFormat::MIME_TYPE,
            'Cache-Control' => 'no-store',
        ]);
    }
}
