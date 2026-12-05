<?php

namespace App\Services\Acceso\Auditoria;

use App\Models\User;

/**
 * Elemento sobre el que se hace una acción auditada (contracts/auditoria.md).
 * La descripción es una instantánea legible que sigue teniendo sentido aunque el elemento cambie.
 */
final readonly class ElementoAuditado
{
    public function __construct(
        public string $tipo,
        public string $id,
        public string $descripcion,
    ) {}

    public static function deUsuario(User $usuario): self
    {
        return new self('Usuario', (string) $usuario->getKey(), "{$usuario->name} <{$usuario->email}>");
    }
}
