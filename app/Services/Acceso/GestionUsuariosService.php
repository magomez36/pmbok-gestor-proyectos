<?php

namespace App\Services\Acceso;

use App\Models\Rol;
use App\Models\User;
use App\Notifications\Acceso\EstablecerContrasena;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambio;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Closure;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use MongoDB\BSON\Regex;

/**
 * Gestión de usuarios por el Superadmin (spec 002, historia 3; FR-013 a FR-018; research D-14, D-18).
 *
 * Cada cambio y su entrada de auditoría van en la misma transacción: si la bitácora falla, el cambio
 * se deshace (FR-030). Los correos se envían después del commit, para no avisar de algo que no ocurrió.
 * Las reglas de negocio incumplidas se lanzan como errores de validación en el campo que corresponde.
 */
class GestionUsuariosService
{
    public const POR_PAGINA = 25;

    private const CAMPOS_DE_DATOS = ['name', 'email'];

    public function __construct(private readonly Auditoria $auditoria) {}

    /**
     * @param  array{name: string, email: string, rol: string}  $datos
     */
    public function crear(array $datos): User
    {
        return $this->transaccion(function () use ($datos) {
            $usuario = User::query()->create([
                'name' => $datos['name'],
                'email' => $datos['email'],
                'rol' => Rol::from($datos['rol']),
                'activo' => true,
            ]);

            $this->auditoria->registrar(
                'acceso.usuario.creado',
                'Alta de usuario',
                ElementoAuditado::deUsuario($usuario),
                Cambios::entre([], $usuario->only(['name', 'email', 'rol', 'activo']), ['name', 'email', 'rol', 'activo']),
            );

            // El correo sale dentro de la transacción: si no se puede enviar, no queda un alta a medias
            // (sin enlace) que impida reintentar con el mismo correo.
            $usuario->notify(new EstablecerContrasena($this->broker()->createToken($usuario)));

            return $usuario;
        });
    }

    /**
     * @param  array{name: string, email: string, rol: string}  $datos
     */
    public function actualizar(User $usuario, array $datos): User
    {
        $rolNuevo = Rol::from($datos['rol']);

        if ($usuario->rol === Rol::Superadmin && $rolNuevo !== Rol::Superadmin && $this->esElUltimoSuperadminActivo($usuario)) {
            throw ValidationException::withMessages(['rol' => 'No puedes quitar el rol de Superadmin al último Superadmin activo.']);
        }

        return $this->transaccion(function () use ($usuario, $datos, $rolNuevo) {
            $antes = $usuario->only([...self::CAMPOS_DE_DATOS, 'rol']);
            $usuario->fill(['name' => $datos['name'], 'email' => $datos['email'], 'rol' => $rolNuevo])->save();
            $despues = $usuario->only([...self::CAMPOS_DE_DATOS, 'rol']);

            $cambiosDeDatos = Cambios::entre($antes, $despues, self::CAMPOS_DE_DATOS);
            $cambiosDeRol = Cambios::entre($antes, $despues, ['rol']);

            if ($cambiosDeDatos !== []) {
                $this->auditoria->registrar('acceso.usuario.editado', 'Edición de datos de usuario', ElementoAuditado::deUsuario($usuario), $cambiosDeDatos);
            }

            if ($cambiosDeRol !== []) {
                $this->auditoria->registrar('acceso.usuario.rol_cambiado', 'Cambio de rol', ElementoAuditado::deUsuario($usuario), $cambiosDeRol);
            }

            return $usuario;
        });
    }

    public function desactivar(User $usuario): void
    {
        if ($usuario->is(auth()->user())) {
            throw ValidationException::withMessages(['estado' => 'No puedes desactivar tu propia cuenta.']);
        }

        if ($usuario->esSuperadmin() && $this->esElUltimoSuperadminActivo($usuario)) {
            throw ValidationException::withMessages(['estado' => 'No puedes desactivar al último Superadmin activo.']);
        }

        $this->cambiarEstado($usuario, false, 'acceso.usuario.desactivado', 'Desactivación de usuario');
    }

    public function reactivar(User $usuario): void
    {
        $this->cambiarEstado($usuario, true, 'acceso.usuario.reactivado', 'Reactivación de usuario');
    }

    /** Envía un enlace nuevo para establecer la contraseña; el anterior deja de valer (FR-015). */
    public function reenviarEnlace(User $usuario): void
    {
        if (! $usuario->activo) {
            throw ValidationException::withMessages(['enlace' => 'Solo se puede enviar el enlace a un usuario activo.']);
        }

        // Si el correo no sale, no queda registrado un reenvío que no ocurrió.
        $this->transaccion(function () use ($usuario) {
            $this->auditoria->registrar(
                'acceso.usuario.enlace_reenviado',
                'Reenvío del enlace para establecer la contraseña',
                ElementoAuditado::deUsuario($usuario),
            );

            $usuario->notify(new EstablecerContrasena($this->broker()->createToken($usuario)));
        });
    }

    /**
     * @param  array{buscar?: string|null, rol?: string|null, estado?: string|null}  $filtros
     * @return LengthAwarePaginator<int, User>
     */
    public function listar(array $filtros): LengthAwarePaginator
    {
        $consulta = User::query()->orderBy('name');
        $buscar = trim((string) ($filtros['buscar'] ?? ''));

        if ($buscar !== '') {
            // Búsqueda literal: se escapan los metacaracteres de la expresión regular.
            $patron = new Regex(preg_quote($buscar), 'i');
            $consulta->where(fn ($q) => $q->where('name', 'regex', $patron)->orWhere('email', 'regex', $patron));
        }

        if (($filtros['rol'] ?? null) !== null) {
            $consulta->where('rol', $filtros['rol']);
        }

        match ($filtros['estado'] ?? null) {
            'activos' => $consulta->where('activo', true),
            'desactivados' => $consulta->where('activo', false),
            default => null,
        };

        return $consulta->paginate(self::POR_PAGINA)->withQueryString();
    }

    /**
     * @return array<string, int> número de usuarios activos por valor de rol
     */
    public function contarActivosPorRol(): array
    {
        $conteo = [];

        foreach (Rol::cases() as $rol) {
            $conteo[$rol->value] = User::query()->where('rol', $rol->value)->where('activo', true)->count();
        }

        return $conteo;
    }

    private function cambiarEstado(User $usuario, bool $activo, string $accion, string $descripcion): void
    {
        if ($usuario->activo === $activo) {
            return;
        }

        $this->transaccion(function () use ($usuario, $activo, $accion, $descripcion) {
            $usuario->forceFill(['activo' => $activo, 'desactivado_en' => $activo ? null : now()])->save();

            $this->auditoria->registrar($accion, $descripcion, ElementoAuditado::deUsuario($usuario), [
                new Cambio('activo', ! $activo, $activo),
            ]);
        });
    }

    private function esElUltimoSuperadminActivo(User $usuario): bool
    {
        return $usuario->activo
            && User::query()->where('rol', Rol::Superadmin->value)->where('activo', true)->count() <= 1;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $operacion
     * @return T
     */
    private function transaccion(Closure $operacion): mixed
    {
        return DB::connection('mongodb')->transaction($operacion);
    }

    private function broker(): PasswordBroker
    {
        $broker = Password::broker();
        assert($broker instanceof PasswordBroker);

        return $broker;
    }
}
