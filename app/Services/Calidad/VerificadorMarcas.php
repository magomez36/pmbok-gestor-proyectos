<?php

namespace App\Services\Calidad;

/**
 * Busca la marca de no verificado en las líneas añadidas de un diff
 * (data-model.md, AparicionMarca; research.md D-02 y D-17).
 */
final class VerificadorMarcas
{
    /**
     * Rutas excluidas: los documentos que definen o explican la regla (D-17 y D-25).
     * Las que acaban en "/" son directorios (prefijo); el resto, archivos exactos en la raíz.
     */
    public const EXCLUSIONES = [
        'AGENTS.md',
        'CONTRIBUTING.md',
        'plan.md',
        'CLAUDE.md',
        '.github/',
        'docs/',
        'specs/001-base-y-ci/',
        '.claude/',
        '.specify/memory/',
    ];

    /** Patrón escapado: no coincide con su propio texto en el código fuente. */
    private const PATRON = '/\[\s*NO\s+VERIFICADO\s*\]/iu';

    public function __construct(private readonly ParserDiff $parser = new ParserDiff) {}

    /**
     * @return list<AparicionMarca>
     */
    public function buscar(string $diff): array
    {
        $apariciones = [];

        foreach ($this->parser->lineasAnadidas($diff) as $linea) {
            if ($this->estaExcluido($linea->archivo) || preg_match(self::PATRON, $linea->texto) !== 1) {
                continue;
            }

            $apariciones[] = new AparicionMarca($linea->archivo, $linea->linea, trim($linea->texto));
        }

        return $apariciones;
    }

    public function estaExcluido(string $archivo): bool
    {
        foreach (self::EXCLUSIONES as $exclusion) {
            $coincide = str_ends_with($exclusion, '/')
                ? str_starts_with($archivo, $exclusion)
                : $archivo === $exclusion;

            if ($coincide) {
                return true;
            }
        }

        return false;
    }
}
