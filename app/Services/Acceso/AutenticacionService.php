<?php

namespace App\Services\Acceso;

use App\Models\User;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Timebox;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Inicio y cierre de sesión (spec 002, historia 1; research D-08, D-09, D-14).
 *
 * El inicio de sesión no se completa si su registro en la bitácora falla (FR-030): la actualización
 * de `ultimo_acceso_en` y la entrada van en la misma transacción y la sesión se abre después del
 * commit. Los rechazos y el cierre de sesión siempre se completan; si su auditoría falla, el error
 * va al log.
 */
class AutenticacionService
{
    public const MOTIVO_USUARIO = 'usuario';

    public const MOTIVO_CUENTA_DESACTIVADA = 'cuenta_desactivada';

    public const INTENTOS_MAXIMOS = 5;

    public const SEGUNDOS_DE_BLOQUEO = 60;

    /** Duración mínima de una comprobación de credenciales fallida, como la de `SessionGuard`. */
    public const MICROSEGUNDOS_MINIMOS = 200_000;

    public function __construct(private readonly Auditoria $auditoria) {}

    /**
     * @throws ValidationException si las credenciales no valen, la cuenta está desactivada o hay bloqueo
     */
    public function iniciarSesion(string $correo, string $contrasena, ?string $ip): void
    {
        $correo = User::normalizarCorreo($correo);
        $clave = $correo.'|'.$ip;
        $bloqueo = 'bloqueo|'.$clave;

        if (RateLimiter::tooManyAttempts($bloqueo, 1)) {
            $this->registrarFallo($correo, 'bloqueo');

            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($bloqueo)]),
            ]);
        }

        // Toda comprobación fallida dura lo mismo (correo inexistente, contraseña errónea o cuenta
        // desactivada), para que el tiempo de respuesta no revele cuál falló (FR-002).
        [$valida, $usuario] = (new Timebox)->call(function (Timebox $timebox) use ($correo, $contrasena) {
            $valida = $this->guardia()->validate(['email' => $correo, 'password' => $contrasena]);
            $usuario = $this->guardia()->getLastAttempted();

            if ($valida && $usuario instanceof User && $usuario->activo) {
                $timebox->returnEarly();
            }

            return [$valida, $usuario];
        }, self::MICROSEGUNDOS_MINIMOS);

        if (! $usuario instanceof User || ! $valida) {
            $this->rechazar($clave, $correo, 'credenciales', $usuario instanceof User ? $usuario : null);
        }

        if (! $usuario->activo) {
            $this->rechazar($clave, $correo, self::MOTIVO_CUENTA_DESACTIVADA, $usuario);
        }

        DB::connection('mongodb')->transaction(function () use ($usuario) {
            $usuario->forceFill(['ultimo_acceso_en' => now()])->save();

            // La entrada se registra a nombre del usuario aunque la sesión aún no esté abierta.
            $this->guardia()->setUser($usuario);

            try {
                $this->auditoria->registrar('acceso.sesion.iniciada', 'Inicio de sesión', ElementoAuditado::deUsuario($usuario));
            } catch (Throwable $error) {
                $this->guardia()->forgetUser();

                throw $error;
            }
        });

        RateLimiter::clear($clave);
        RateLimiter::clear($bloqueo);
        $this->guardia()->login($usuario);
    }

    /** Cierra la sesión siempre; el fallo de la auditoría solo se anota en el log (FR-030). */
    public function cerrarSesion(string $motivo = self::MOTIVO_USUARIO): void
    {
        $usuario = $this->guardia()->user();

        if ($usuario instanceof User) {
            $this->registrarSinBloquear(fn () => $this->auditoria->registrar(
                'acceso.sesion.cerrada',
                'Cierre de sesión',
                ElementoAuditado::deUsuario($usuario),
                datos: ['motivo' => $motivo],
            ));
        }

        $this->guardia()->logout();
    }

    private function rechazar(string $clave, string $correo, string $motivo, ?User $usuario): never
    {
        // Cuenta los fallos seguidos; al quinto, bloquea 60 segundos completos desde ese momento (FR-003).
        if (RateLimiter::hit($clave, self::SEGUNDOS_DE_BLOQUEO) >= self::INTENTOS_MAXIMOS) {
            RateLimiter::hit('bloqueo|'.$clave, self::SEGUNDOS_DE_BLOQUEO);
            RateLimiter::clear($clave);
        }

        $this->registrarFallo($correo, $motivo, $usuario);

        throw ValidationException::withMessages(['email' => __('auth.failed')]);
    }

    private function registrarFallo(string $correo, string $motivo, ?User $usuario = null): void
    {
        $this->registrarSinBloquear(fn () => $this->auditoria->registrar(
            'acceso.sesion.fallida',
            'Inicio de sesión fallido',
            $usuario === null ? null : ElementoAuditado::deUsuario($usuario),
            datos: ['motivo' => $motivo],
            correoIntentado: $correo,
        ));
    }

    private function registrarSinBloquear(callable $registrar): void
    {
        try {
            $registrar();
        } catch (Throwable $error) {
            Log::error('No se pudo registrar en la bitácora de auditoría.', ['excepcion' => $error]);
        }
    }

    private function guardia(): SessionGuard
    {
        return Auth::guard('web');
    }
}
