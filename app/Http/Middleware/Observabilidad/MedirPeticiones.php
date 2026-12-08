<?php

namespace App\Http\Middleware\Observabilidad;

use App\Services\Observabilidad\RegistroMetricas;
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Mide cada petición HTTP (spec 011, contracts/metricas-http.md → "Medición de las peticiones").
 *
 * Va en la pila global para medir también los 404 sin ruta. La etiqueta `ruta` es el nombre de la
 * ruta, su patrón si no tiene nombre o `sin_ruta`, nunca la dirección real (research D-08, D-10).
 * Un fallo al registrar nunca cambia la respuesta (FR-006). El registro se resuelve dentro del `try`, así que
 * tampoco la cambia un almacén que no se puede crear (por ejemplo, METRICAS_ALMACEN=apcu sin APCu).
 */
final class MedirPeticiones
{
    public const RUTA_METRICAS = 'observabilidad.metricas';

    public const SIN_RUTA = 'sin_ruta';

    public function __construct(private readonly Container $contenedor) {}

    public function handle(Request $request, Closure $next): Response
    {
        $inicio = hrtime(true);

        /** @var Response $respuesta */
        $respuesta = $next($request);

        try {
            $ruta = $this->ruta($request);

            if ($ruta !== null) {
                $this->contenedor->make(RegistroMetricas::class)->registrarPeticion(
                    $ruta,
                    $request->getMethod(),
                    $respuesta->getStatusCode(),
                    (hrtime(true) - $inicio) / 1e9,
                );
            }
        } catch (Throwable $error) {
            Log::warning('No se pudieron registrar las métricas de la petición.', ['error' => $error->getMessage()]);
        }

        return $respuesta;
    }

    /** Etiqueta de la ruta, o null si la petición no se mide (/metrics y /up, FR-005). */
    private function ruta(Request $request): ?string
    {
        $ruta = $request->route();

        if (! $ruta instanceof Route) {
            return $request->path() === 'up' ? null : self::SIN_RUTA;
        }

        $nombre = $ruta->getName();

        if ($nombre === self::RUTA_METRICAS || $ruta->uri() === 'up') {
            return null;
        }

        return $nombre ?? $ruta->uri();
    }
}
