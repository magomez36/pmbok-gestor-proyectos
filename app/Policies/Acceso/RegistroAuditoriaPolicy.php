<?php

namespace App\Policies\Acceso;

use App\Models\RegistroAuditoria;
use App\Models\User;

/** Bitácora: la consulta solo el Superadmin activo y nadie la modifica (spec 002, FR-026, FR-028). */
class RegistroAuditoriaPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->esSuperadmin();
    }

    public function view(User $usuario, RegistroAuditoria $registro): bool
    {
        return $usuario->esSuperadmin();
    }

    public function update(User $usuario, RegistroAuditoria $registro): bool
    {
        return false;
    }

    public function delete(User $usuario, RegistroAuditoria $registro): bool
    {
        return false;
    }
}
