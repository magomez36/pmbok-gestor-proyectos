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

    /** Ruta nueva del archivo actual; null si se borra. */
    private ?string $archivo = null;

    private bool $enHunk = false;

    private int $numero = 0;

    /** @var list<LineaAnadida> */
    private array $lineas = [];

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

        if (preg_match('/^(diff --git |\+\+\+ )/m', $diff) !== 1) {
            throw new InvalidArgumentException('El texto no es un diff unificado de git.');
        }

        $this->archivo = null;
        $this->enHunk = false;
        $this->numero = 0;
        $this->lineas = [];

        foreach (preg_split('/\r?\n/', $diff) ?: [] as $linea) {
            $this->procesar($linea);
        }

        return $this->lineas;
    }

    private function procesar(string $linea): void
    {
        if (str_starts_with($linea, 'diff --git ')) {
            $this->archivo = null;
            $this->enHunk = false;
        } elseif (! $this->enHunk && str_starts_with($linea, '+++ ')) {
            $this->archivo = $this->rutaNueva(substr($linea, 4));
        } elseif (str_starts_with($linea, '@@')) {
            $this->abrirHunk($linea);
        } elseif ($this->enHunk) {
            $this->procesarLineaDeHunk($linea);
        }
    }

    private function abrirHunk(string $cabecera): void
    {
        if (preg_match(self::CABECERA_HUNK, $cabecera, $coincidencia) !== 1) {
            throw new InvalidArgumentException("Cabecera de hunk ilegible: {$cabecera}");
        }

        $this->enHunk = true;
        $this->numero = (int) $coincidencia[1];
    }

    private function procesarLineaDeHunk(string $linea): void
    {
        if (str_starts_with($linea, '+') && $this->archivo !== null) {
            $this->lineas[] = new LineaAnadida($this->archivo, $this->numero, substr($linea, 1));
        }

        if (str_starts_with($linea, '+') || str_starts_with($linea, ' ')) {
            $this->numero++;
        }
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
