<?php

namespace Database\Seeders\Portafolio\Demostracion;

use App\Models\User;

/**
 * Un proyecto de demostración (spec 003, research D-18): datos fijos y realistas.
 */
interface ProyectoDemostracion
{
    public function codigo(): string;

    /** Correo del gerente de prueba de la 002 al que se asigna. */
    public function gerente(): string;

    public function crear(ConstructorDemostracion $c, User $gerente): void;
}
