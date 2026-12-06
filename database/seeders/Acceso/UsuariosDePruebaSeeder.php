<?php

namespace Database\Seeders\Acceso;

use App\Models\Rol;
use App\Models\User;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use MongoDB\Laravel\Connection;

/**
 * Usuarios de prueba (spec 002, FR-035; research D-26): 1 Superadmin y 3 gerentes con la contraseña
 * común documentada en el README. Solo en local y testing: es una lista de entornos permitidos, para
 * que un entorno nuevo nunca reciba credenciales públicas por descuido. Idempotente: no duplica
 * usuarios ni cambia contraseñas que ya existan.
 */
class UsuariosDePruebaSeeder extends Seeder
{
    public const CONTRASENA = 'Pmbok2026!';

    /** @var list<string> */
    public const ENTORNOS_PERMITIDOS = ['local', 'testing'];

    /** @var list<array{string, string, Rol}> */
    public const USUARIOS = [
        ['pmo@pmbok.local', 'Laura Méndez', Rol::Superadmin],
        ['gerente1@pmbok.local', 'Carlos Ruiz', Rol::Administrador],
        ['gerente2@pmbok.local', 'Ana Torres', Rol::Administrador],
        ['gerente3@pmbok.local', 'Diego Paredes', Rol::Administrador],
    ];

    public function run(Auditoria $auditoria): void
    {
        if (! app()->environment(self::ENTORNOS_PERMITIDOS)) {
            $this->command?->warn('UsuariosDePruebaSeeder: no se crean usuarios de prueba en el entorno "'.app()->environment().'" (solo en local y testing).');

            return;
        }

        $this->asegurarConexion();

        foreach (self::USUARIOS as [$correo, $nombre, $rol]) {
            if (User::query()->where('email', $correo)->exists()) {
                continue;
            }

            DB::connection('mongodb')->transaction(function () use ($auditoria, $correo, $nombre, $rol) {
                $usuario = User::query()->create([
                    'name' => $nombre,
                    'email' => $correo,
                    'password' => self::CONTRASENA,
                    'rol' => $rol,
                    'activo' => true,
                ]);

                $auditoria->registrar(
                    'acceso.usuario.creado',
                    'Alta de usuario',
                    ElementoAuditado::deUsuario($usuario),
                    Cambios::entre([], $usuario->only(['name', 'email', 'rol', 'activo']), ['name', 'email', 'rol', 'activo']),
                    ['origen' => 'seeder de usuarios de prueba'],
                );
            });
        }
    }

    /**
     * `migrate:fresh --seed` desconecta MongoDB en `db:wipe` y laravel-mongodb 5.12 no reconecta al
     * abrir una transacción ("startSession() on null"): se pide una conexión nueva (research D-14).
     */
    private function asegurarConexion(): void
    {
        $conexion = DB::connection('mongodb');

        if ($conexion instanceof Connection && $conexion->getClient() === null) {
            DB::purge('mongodb');
        }
    }
}
