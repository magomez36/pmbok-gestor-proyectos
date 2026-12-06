<?php

namespace App\Policies\Acceso;

use App\Models\User;
use App\Services\Acceso\Proyectos\AccesoProyectos;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use Illuminate\Auth\Access\Response;

/**
 * Policy base para todo recurso de un proyecto (spec 002, contracts/autorizacion-proyectos.md).
 * La 003 la extiende para Proyecto y las specs 004-010 para sus recursos.
 */
abstract class PoliticaDeProyecto
{
    public function __construct(protected readonly AccesoProyectos $acceso) {}

    public function view(User $usuario, AsignadoAGerente $recurso): Response
    {
        return $this->acceso->ver($usuario, $recurso);
    }

    public function update(User $usuario, AsignadoAGerente $recurso): Response
    {
        return $this->acceso->gestionar($usuario, $recurso);
    }

    public function delete(User $usuario, AsignadoAGerente $recurso): Response
    {
        return $this->acceso->gestionar($usuario, $recurso);
    }

    public function administrar(User $usuario, AsignadoAGerente $recurso): Response
    {
        return $this->acceso->administrar($usuario, $recurso);
    }
}
