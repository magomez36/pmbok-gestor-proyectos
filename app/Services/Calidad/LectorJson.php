<?php

namespace App\Services\Calidad;

/**
 * Carga un JSON de informe; devuelve null si falta o es inválido.
 */
final class LectorJson
{
    /**
     * @return array<mixed>|null
     */
    public static function cargar(?string $ruta): ?array
    {
        if ($ruta === null || ! is_file($ruta)) {
            return null;
        }

        $datos = json_decode((string) file_get_contents($ruta), true);

        return is_array($datos) ? $datos : null;
    }
}
