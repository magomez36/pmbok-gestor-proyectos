<?php

namespace App\Services\Calidad;

/**
 * Una línea añadida que contiene la marca de no verificado (data-model.md, AparicionMarca).
 */
final readonly class AparicionMarca
{
    public const LONGITUD_MAXIMA_TEXTO = 200;

    public string $texto;

    public function __construct(
        public string $archivo,
        public int $linea,
        string $texto,
    ) {
        $this->texto = mb_substr($texto, 0, self::LONGITUD_MAXIMA_TEXTO);
    }

    /**
     * @return array{archivo: string, linea: int, texto: string}
     */
    public function toArray(): array
    {
        return ['archivo' => $this->archivo, 'linea' => $this->linea, 'texto' => $this->texto];
    }
}
