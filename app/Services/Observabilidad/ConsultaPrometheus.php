<?php

namespace App\Services\Observabilidad;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Consulta instantánea a la API HTTP de Prometheus (`/api/v1/query`) que devuelve un único número.
 */
final class ConsultaPrometheus
{
    public const TIEMPO_MAXIMO = 10;

    /**
     * Valor de la consulta, o null si no hay resultado, es NaN o Prometheus devuelve un error.
     *
     * @throws PrometheusNoResponde si no se puede conectar o no responde a tiempo
     */
    public function valor(string $prometheus, string $consulta, int $momento): ?float
    {
        try {
            $respuesta = Http::timeout(self::TIEMPO_MAXIMO)
                ->acceptJson()
                ->get(rtrim($prometheus, '/').'/api/v1/query', ['query' => $consulta, 'time' => $momento]);
        } catch (ConnectionException $error) {
            throw new PrometheusNoResponde($error->getMessage(), previous: $error);
        }

        $valor = $respuesta->successful() && $respuesta->json('status') === 'success'
            ? $respuesta->json('data.result.0.value.1')
            : null;

        if (! is_numeric($valor) || is_nan((float) $valor)) {
            return null;
        }

        return (float) $valor;
    }
}
