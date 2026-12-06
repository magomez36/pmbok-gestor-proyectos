<?php

namespace App\Services\Calidad;

/**
 * Un color que una vista Blade escribe a mano en lugar de usar los tokens del sistema de diseño
 * (docs/sistema-de-diseno.md → "Check del CI").
 */
final readonly class InfraccionEstilo
{
    public const PALETA = 'paleta';

    public const HEXADECIMAL = 'hexadecimal';

    public const FUNCION = 'funcion';

    public const NOMBRE = 'nombre';

    public const MOTIVOS = [
        self::PALETA => 'clase de la paleta por defecto de Tailwind',
        self::HEXADECIMAL => 'color hexadecimal',
        self::FUNCION => 'función de color (rgb, hsl, oklch…)',
        self::NOMBRE => 'color con nombre de CSS',
    ];

    public function __construct(
        public string $archivo,
        public int $linea,
        public string $tipo,
        public string $fragmento,
    ) {}

    public function motivo(): string
    {
        return self::MOTIVOS[$this->tipo] ?? $this->tipo;
    }

    /**
     * @return array{archivo: string, linea: int, tipo: string, motivo: string, fragmento: string}
     */
    public function toArray(): array
    {
        return [
            'archivo' => $this->archivo,
            'linea' => $this->linea,
            'tipo' => $this->tipo,
            'motivo' => $this->motivo(),
            'fragmento' => $this->fragmento,
        ];
    }
}
