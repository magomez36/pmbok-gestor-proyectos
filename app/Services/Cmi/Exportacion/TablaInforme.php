<?php

namespace App\Services\Cmi\Exportacion;

/** Tabla de un informe: una sección del PDF y una hoja de Excel (spec 010, research D-06). */
final readonly class TablaInforme
{
    /**
     * @param  string  $titulo  hasta 31 caracteres, el límite del nombre de una hoja
     * @param  list<string>  $cabecera
     * @param  list<list<string|Cifra>>  $filas
     */
    public function __construct(public string $titulo, public array $cabecera, public array $filas) {}
}
