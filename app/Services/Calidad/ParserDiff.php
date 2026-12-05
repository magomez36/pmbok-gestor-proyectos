<?php

namespace App\Services\Calidad;

use InvalidArgumentException;

/**
 * Extrae las líneas añadidas de un diff unificado de git
 * (data-model.md, AparicionMarca.archivo y AparicionMarca.linea).
 */
final class ParserDiff
{
    private const CABECERA_HUNK = '/^@@ -\d+(?:,\d+)? \+(\d+)(?:,\d+)? @@/';

    /**
     * @return list<LineaAnadida>
     *
     * @throws InvalidArgumentException si el diff no se puede interpretar
     */
    public function lineasAnadidas(string $diff): array
    {
        if (trim($diff) === '') {
            return [];
        }

        $lineas = [];
        $archivo = null;
        $enHunk = false;
        $numero = 0;
        $vioArchivo = false;

        foreach (preg_split('/\r?\n/', $diff) ?: [] as $linea) {
            if (str_starts_with($linea, 'diff --git ')) {
                $archivo = null;
                $enHunk = false;
                $vioArchivo = true;

                continue;
            }

            if (! $enHunk && str_starts_with($linea, '+++ ')) {
                $archivo = $this->rutaNueva(substr($linea, 4));
                $vioArchivo = true;

                continue;
            }

            if (str_starts_with($linea, '@@')) {
                if (preg_match(self::CABECERA_HUNK, $linea, $coincidencia) !== 1) {
                    throw new InvalidArgumentException("Cabecera de hunk ilegible: {$linea}");
                }
                $enHunk = true;
                $numero = (int) $coincidencia[1];

                continue;
            }

            if (! $enHunk) {
                continue;
            }

            if (str_starts_with($linea, '+')) {
                if ($archivo !== null) {
                    $lineas[] = new LineaAnadida($archivo, $numero, substr($linea, 1));
                }
                $numero++;
            } elseif (str_starts_with($linea, ' ')) {
                $numero++;
            }
        }

        if (! $vioArchivo) {
            throw new InvalidArgumentException('El texto no es un diff unificado de git.');
        }

        return $lineas;
    }

    private function rutaNueva(string $ruta): ?string
    {
        $ruta = $this->sinComillas(trim($ruta));

        if ($ruta === '/dev/null') {
            return null;
        }

        return str_starts_with($ruta, 'b/') ? substr($ruta, 2) : $ruta;
    }

    /**
     * Git entrecomilla las rutas con caracteres especiales y escapa los bytes no ASCII
     * en octal (core.quotePath). Se deshace para comparar con las exclusiones.
     */
    private function sinComillas(string $ruta): string
    {
        if (strlen($ruta) < 2 || ! str_starts_with($ruta, '"') || ! str_ends_with($ruta, '"')) {
            return $ruta;
        }

        return stripcslashes(substr($ruta, 1, -1));
    }
}
