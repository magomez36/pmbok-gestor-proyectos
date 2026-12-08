<?php

namespace App\Services\Cmi\Exportacion;

/** Contenido de una exportación, igual para el PDF y para Excel (spec 010, FR-009, SC-002; research D-06). */
final readonly class Informe
{
    /**
     * @param  string  $archivo  nombre del archivo, sin extensión
     * @param  list<TablaInforme>  $tablas
     */
    public function __construct(public string $titulo, public string $archivo, public array $tablas) {}
}
