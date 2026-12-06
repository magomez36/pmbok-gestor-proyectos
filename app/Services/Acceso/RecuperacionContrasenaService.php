<?php

namespace App\Services\Acceso;

use App\Models\User;
use App\Notifications\Acceso\RestablecerContrasena;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambio;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Recuperación de contraseña y primera contraseña (spec 002, historia 4; FR-007 a FR-011; research D-10).
 *
 * Para no revelar qué correos existen, el límite de un envío por minuto se aplica a la clave del
 * correo antes de buscar la cuenta, y la respuesta es la misma exista o no.
 */
class RecuperacionContrasenaService
{
    public const ENVIADO = 'passwords.sent';

    public const ESPERAR = 'passwords.throttled';

    public const SEGUNDOS_ENTRE_ENVIOS = 60;

    public function __construct(private readonly Auditoria $auditoria) {}

    public static function claveDelLimite(string $correo): string
    {
        return 'recuperacion|'.User::normalizarCorreo($correo);
    }

    /** @return self::ENVIADO|self::ESPERAR clave de traducción del aviso que se muestra */
    public function solicitarEnlace(string $correo): string
    {
        $correo = User::normalizarCorreo($correo);
        $clave = self::claveDelLimite($correo);

        if (RateLimiter::tooManyAttempts($clave, 1)) {
            return self::ESPERAR;
        }

        RateLimiter::hit($clave, self::SEGUNDOS_ENTRE_ENVIOS);
        $usuario = User::query()->where('email', $correo)->where('activo', true)->first();

        // Una petición de enlace no concede nada por sí misma: se completa siempre y, si la bitácora
        // falla, el error queda en el log (FR-030).
        $enviado = false;

        if ($usuario instanceof User) {
            try {
                $usuario->notify(new RestablecerContrasena($this->broker()->createToken($usuario)));
                $enviado = true;
            } catch (Throwable $error) {
                // La respuesta no cambia: un error solo con cuentas existentes revelaría cuáles existen.
                Log::error('No se pudo enviar el correo de recuperación de contraseña.', ['excepcion' => $error]);
            }
        }

        $this->registrarSinBloquear($correo, $usuario, $enviado);

        return self::ENVIADO;
    }

    /**
     * Cambia la contraseña con un enlace válido y abre la sesión (FR-009, FR-010).
     *
     * @throws ValidationException si el enlace no vale o la cuenta no está activa
     */
    public function restablecer(string $correo, string $token, string $contrasena): User
    {
        $correo = User::normalizarCorreo($correo);
        $usuario = User::query()->where('email', $correo)->where('activo', true)->first();

        if (! $usuario instanceof User || ! $this->broker()->tokenExists($usuario, $token)) {
            throw ValidationException::withMessages(['email' => __('passwords.token')]);
        }

        DB::connection('mongodb')->transaction(function () use ($usuario, $contrasena) {
            $usuario->forceFill(['password' => $contrasena, 'remember_token' => Str::random(60)])->save();

            // La entrada se registra a nombre de la persona aunque la sesión aún no esté abierta.
            $this->guardia()->setUser($usuario);

            try {
                $this->auditoria->registrar(
                    'acceso.contrasena.restablecida',
                    'Cambio de contraseña',
                    ElementoAuditado::deUsuario($usuario),
                    [new Cambio('password', null, null)],
                );
            } catch (Throwable $error) {
                $this->guardia()->forgetUser();

                throw $error;
            }

            // Enlace de un solo uso: se borra al usarlo, en la misma transacción que el cambio (FR-008).
            $this->broker()->deleteToken($usuario);
        });

        event(new PasswordReset($usuario));
        $this->guardia()->login($usuario);

        return $usuario;
    }

    private function registrarSinBloquear(string $correo, ?User $usuario, bool $enviado): void
    {
        try {
            $this->auditoria->registrar(
                'acceso.contrasena.enlace_solicitado',
                'Petición de enlace de recuperación',
                $usuario === null ? null : ElementoAuditado::deUsuario($usuario),
                datos: ['enviado' => $enviado],
                correoIntentado: $correo,
            );
        } catch (Throwable $error) {
            Log::error('No se pudo registrar en la bitácora de auditoría.', ['excepcion' => $error]);
        }
    }

    private function broker(): PasswordBroker
    {
        $broker = Password::broker();
        assert($broker instanceof PasswordBroker);

        return $broker;
    }

    private function guardia(): SessionGuard
    {
        return Auth::guard('web');
    }
}
