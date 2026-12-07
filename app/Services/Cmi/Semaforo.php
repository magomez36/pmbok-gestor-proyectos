<?php

namespace App\Services\Cmi;

/** Color de un indicador o de la salud de un proyecto (spec 005, data-model.md → Semaforo; research D-01). */
enum Semaforo: string
{
    case Verde = 'verde';
    case Amarillo = 'amarillo';
    case Rojo = 'rojo';

    /** Para indicadores en los que un valor mayor es mejor (CPI y SPI). El límite cuenta como el color mejor. */
    public static function segunUmbrales(float $valor, float $verde, float $amarillo): self
    {
        return match (true) {
            $valor >= $verde => self::Verde,
            $valor >= $amarillo => self::Amarillo,
            default => self::Rojo,
        };
    }

    /** El peor de los que hay; null si no hay ninguno. */
    public static function peor(?self ...$semaforos): ?self
    {
        $disponibles = array_filter($semaforos);
        usort($disponibles, fn (self $a, self $b) => $b->gravedad() <=> $a->gravedad());

        return $disponibles[0] ?? null;
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Verde => 'Verde',
            self::Amarillo => 'Amarillo',
            self::Rojo => 'Rojo',
        };
    }

    /** Qué significa el color, para explicarlo con palabras. */
    public function situacion(): string
    {
        return match ($this) {
            self::Verde => 'dentro del plan',
            self::Amarillo => 'en riesgo',
            self::Rojo => 'fuera del plan',
        };
    }

    /** De 0 (verde) a 2 (rojo), para ordenar de peor a mejor. */
    public function gravedad(): int
    {
        return match ($this) {
            self::Verde => 0,
            self::Amarillo => 1,
            self::Rojo => 2,
        };
    }
}
