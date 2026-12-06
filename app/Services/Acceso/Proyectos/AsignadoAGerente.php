<?php

namespace App\Services\Acceso\Proyectos;

/**
 * Recurso que pertenece a un proyecto con gerente asignado (spec 002, contracts/autorizacion-proyectos.md).
 * El Proyecto de la 003 devuelve su gerente_id; un recurso hijo delega en su proyecto.
 */
interface AsignadoAGerente
{
    /** _id (cadena) del gerente asignado al proyecto al que pertenece el recurso, o null si no tiene. */
    public function gerenteAsignadoId(): ?string;
}
