<?php

namespace App\Services\Cmi;

/** Salud de un proyecto: color, causa y semáforo de cada índice (spec 005, data-model.md → Salud). */
final readonly class Salud
{
    public function __construct(
        public Semaforo $semaforo,
        public ?Semaforo $costo,
        public ?Semaforo $cronograma,
        public bool $medida,
        public string $explicacion,
    ) {}
}
