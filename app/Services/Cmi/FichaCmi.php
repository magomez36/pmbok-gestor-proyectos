<?php

namespace App\Services\Cmi;

use App\Models\Proyecto;

/** Un proyecto en el cuadro de mando (spec 005, data-model.md → FichaCmi). */
final readonly class FichaCmi
{
    /**
     * @param  int|null  $dias  días naturales en la fase actual; null si el proyecto está cerrado
     * @param  list<string>  $alertas  motivos por los que necesita atención
     */
    public function __construct(
        public Proyecto $proyecto,
        public Desempeno $desempeno,
        public Salud $salud,
        public ?int $dias,
        public array $alertas,
    ) {}
}
