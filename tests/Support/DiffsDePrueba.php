<?php

namespace Tests\Support;

/**
 * Diffs unificados de prueba construidos en memoria (spec 001, T042).
 * La marca se forma por concatenación para que ningún archivo del repositorio
 * fuera de las exclusiones la contenga de forma literal (D-17).
 */
final class DiffsDePrueba
{
    public const MARCA = '[NO'.' VERIFICADO]';

    public const MARCA_MINUSCULAS = '[no'.' verificado]';

    public const MARCA_CON_ESPACIOS = '[ NO'."  \t".'VERIFICADO ]';

    /**
     * Diff de un archivo modificado con las líneas añadidas y de contexto indicadas.
     *
     * @param  list<string>  $lineas  cada una empieza por '+', '-' o ' '
     */
    public static function archivo(string $ruta, array $lineas, int $inicioNuevo = 1): string
    {
        $nuevas = count(array_filter($lineas, fn (string $l) => ! str_starts_with($l, '-')));
        $viejas = count(array_filter($lineas, fn (string $l) => ! str_starts_with($l, '+')));

        return implode("\n", [
            "diff --git a/{$ruta} b/{$ruta}",
            'index 1111111..2222222 100644',
            "--- a/{$ruta}",
            "+++ b/{$ruta}",
            "@@ -{$inicioNuevo},{$viejas} +{$inicioNuevo},{$nuevas} @@",
            ...$lineas,
        ])."\n";
    }

    public static function archivoNuevo(string $ruta, string ...$lineas): string
    {
        return implode("\n", [
            "diff --git a/{$ruta} b/{$ruta}",
            'new file mode 100644',
            'index 0000000..3333333',
            '--- /dev/null',
            "+++ b/{$ruta}",
            '@@ -0,0 +1,'.count($lineas).' @@',
            ...array_map(fn (string $l) => '+'.$l, $lineas),
        ])."\n";
    }

    public static function archivoBorrado(string $ruta, string ...$lineas): string
    {
        return implode("\n", [
            "diff --git a/{$ruta} b/{$ruta}",
            'deleted file mode 100644',
            'index 3333333..0000000',
            "--- a/{$ruta}",
            '+++ /dev/null',
            '@@ -1,'.count($lineas).' +0,0 @@',
            ...array_map(fn (string $l) => '-'.$l, $lineas),
        ])."\n";
    }

    public static function renombrado(string $origen, string $destino, string $lineaAnadida): string
    {
        return implode("\n", [
            "diff --git a/{$origen} b/{$destino}",
            'similarity index 90%',
            "rename from {$origen}",
            "rename to {$destino}",
            'index 4444444..5555555 100644',
            "--- a/{$origen}",
            "+++ b/{$destino}",
            '@@ -3,0 +4 @@',
            '+'.$lineaAnadida,
        ])."\n";
    }
}
