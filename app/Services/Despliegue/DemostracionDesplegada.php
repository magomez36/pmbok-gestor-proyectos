<?php

namespace App\Services\Despliegue;

use App\Models\Proyecto;
use App\Models\Rol;
use App\Models\User;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambio;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\Demostracion\ConstructorDemostracion;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Datos de demostración del entorno desplegado (spec 011, data-model.md §4; research D-05 y D-25).
 *
 * Reutiliza, sin cambiarlos, los usuarios y proyectos de demostración de las specs 002 y 003, pero con
 * la contraseña secreta del alojamiento (nunca la pública de local). Crea lo que falta, repara los
 * usuarios (reactivación y contraseña) y no toca los proyectos que ya existen. Cada cambio va en su
 * transacción con su entrada de auditoría.
 */
final class DemostracionDesplegada
{
    public const ORIGEN = 'demostración desplegada';

    public const DESACTIVADA = 'Demostración desactivada';

    public const CONTRASENA_CORTA = 'DEMO_CONTRASENA falta o es demasiado corta (mínimo 12)';

    public const CONTRASENA_PUBLICA = 'DEMO_CONTRASENA no puede ser la contraseña pública del entorno local';

    public function __construct(
        private readonly Auditoria $auditoria,
        private readonly Container $contenedor,
    ) {}

    public function preparar(): ResultadoDemostracion
    {
        $contrasena = config('despliegue.demostracion.contrasena');
        $motivo = $this->motivoParaOmitir($contrasena);

        if ($motivo !== null || ! is_string($contrasena)) {
            return ResultadoDemostracion::omitida($motivo ?? self::CONTRASENA_CORTA);
        }

        $creados = 0;
        $reparados = 0;
        foreach (UsuariosDePruebaSeeder::USUARIOS as [$correo, $nombre, $rol]) {
            $usuario = User::query()->where('email', $correo)->first();

            if ($usuario === null) {
                $this->crearUsuario($correo, $nombre, $rol, $contrasena);
                $creados++;
            } elseif ($this->repararUsuario($usuario, $contrasena)) {
                $reparados++;
            }
        }

        return ResultadoDemostracion::aplicada($creados, $reparados, $this->crearProyectosQueFaltan());
    }

    /** Por qué no se prepara la demostración, o null si se puede (FR-031). */
    private function motivoParaOmitir(mixed $contrasena): ?string
    {
        return match (true) {
            config('despliegue.demostracion.habilitada') !== true => self::DESACTIVADA,
            // La pública se comprueba antes que la longitud: mide menos de 12 y el aviso tiene que nombrarla.
            is_string($contrasena) && trim($contrasena) === UsuariosDePruebaSeeder::CONTRASENA => self::CONTRASENA_PUBLICA,
            ! is_string($contrasena) || mb_strlen($contrasena) < (int) config('despliegue.demostracion.longitud_minima', 12) => self::CONTRASENA_CORTA,
            default => null,
        };
    }

    private function crearUsuario(string $correo, string $nombre, Rol $rol, string $contrasena): void
    {
        DB::connection('mongodb')->transaction(function () use ($correo, $nombre, $rol, $contrasena) {
            $usuario = User::query()->create([
                'name' => $nombre,
                'email' => $correo,
                'password' => $contrasena,
                'rol' => $rol,
                'activo' => true,
            ]);

            $campos = ['name', 'email', 'rol', 'activo'];
            $this->auditoria->registrar(
                'acceso.usuario.creado',
                'Alta de usuario',
                ElementoAuditado::deUsuario($usuario),
                Cambios::entre([], $usuario->only($campos), $campos),
                ['origen' => self::ORIGEN],
            );
        });
    }

    /** Devuelve true si tuvo que reactivar el usuario o restablecer su contraseña. */
    private function repararUsuario(User $usuario, string $contrasena): bool
    {
        $reactivar = ! $usuario->activo;
        $restablecer = ! Hash::check($contrasena, (string) $usuario->password);

        if (! $reactivar && ! $restablecer) {
            return false;
        }

        DB::connection('mongodb')->transaction(function () use ($usuario, $contrasena, $reactivar, $restablecer) {
            if ($reactivar) {
                $usuario->forceFill(['activo' => true, 'desactivado_en' => null])->save();
                $this->auditoria->registrar(
                    'acceso.usuario.reactivado',
                    'Reactivación de usuario',
                    ElementoAuditado::deUsuario($usuario),
                    [new Cambio('activo', false, true)],
                    ['origen' => self::ORIGEN],
                );
            }

            if ($restablecer) {
                $usuario->forceFill(['password' => $contrasena])->save();
                $this->auditoria->registrar(
                    'despliegue.demostracion.contrasena_restablecida',
                    'Restablecimiento de la contraseña de demostración',
                    ElementoAuditado::deUsuario($usuario),
                    [],
                    ['origen' => self::ORIGEN],
                );
            }
        });

        return true;
    }

    private function crearProyectosQueFaltan(): int
    {
        $creados = 0;

        foreach (ProyectosDemostracionSeeder::proyectos() as $demostracion) {
            if (Proyecto::query()->where('codigo', $demostracion->codigo())->exists()) {
                continue;
            }

            $gerente = User::query()->where('email', $demostracion->gerente())->firstOrFail();

            // El constructor guarda el estado del proyecto que crea: uno nuevo por proyecto, como el seeder.
            $constructor = $this->contenedor->make(ConstructorDemostracion::class);
            DB::connection('mongodb')->transaction(fn () => $demostracion->crear($constructor, $gerente));
            $creados++;
        }

        return $creados;
    }
}
