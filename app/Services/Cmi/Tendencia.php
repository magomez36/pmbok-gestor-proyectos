<?php

namespace App\Services\Cmi;

use App\Models\Enums\SentidoIndicador;

/** Mediciones guardadas de un indicador, de la más antigua a la más reciente (spec 010, FR-003; research D-03). */
final readonly class Tendencia
{
    /** Tamaño del dibujo, con un margen para que la línea no se corte. */
    public const ANCHO = 100;

    public const ALTO = 24;

    private const MARGEN = 2;

    /** @param  array<string, float>  $valores  por día (AAAA-MM-DD), en orden */
    public function __construct(public array $valores, private SentidoIndicador $sentido) {}

    public function direccion(): string
    {
        if (count($this->valores) < 2) {
            return 'Aún no hay tendencia';
        }

        [$anterior, $ultimo] = array_slice(array_values($this->valores), -2);
        $sube = $ultimo > $anterior;

        return match (true) {
            $ultimo === $anterior => 'Sin cambios',
            $sube === ($this->sentido === SentidoIndicador::MayorEsMejor) => 'Mejora',
            default => 'Empeora',
        };
    }

    /** Puntos de la línea para un <polyline>; null si no hay al menos dos mediciones. */
    public function puntos(): ?string
    {
        if (count($this->valores) < 2) {
            return null;
        }

        $valores = array_values($this->valores);
        [$minimo, $maximo] = [min($valores), max($valores)];
        $paso = (self::ANCHO - 2 * self::MARGEN) / (count($valores) - 1);
        $alto = self::ALTO - 2 * self::MARGEN;

        return implode(' ', array_map(function (int $i, float $valor) use ($minimo, $maximo, $paso, $alto) {
            $altura = $maximo > $minimo ? ($maximo - $valor) / ($maximo - $minimo) : 0.5;

            return round(self::MARGEN + $i * $paso, 1).','.round(self::MARGEN + $altura * $alto, 1);
        }, array_keys($valores), $valores));
    }
}
