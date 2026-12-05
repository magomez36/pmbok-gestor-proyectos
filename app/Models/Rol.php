<?php

namespace App\Models;

/**
 * Roles fijos del sistema (spec 002, research D-06). El valor es el que se guarda en `users.rol`.
 */
enum Rol: string
{
    case Superadmin = 'superadmin';
    case Administrador = 'administrador';

    /** Nombre que ve el usuario: el Administrador es el gerente de proyecto (prompt.md §2). */
    public function etiqueta(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin',
            self::Administrador => 'Gerente de proyecto',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::Superadmin => 'Líder de la PMO: gestiona usuarios y roles, consulta todo el portafolio y la bitácora.',
            self::Administrador => 'Gestiona solo los proyectos que tiene asignados.',
        };
    }
}
