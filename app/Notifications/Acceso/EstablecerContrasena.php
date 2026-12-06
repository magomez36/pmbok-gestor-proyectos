<?php

namespace App\Notifications\Acceso;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Correo de bienvenida para establecer la primera contraseña (spec 002, FR-011, FR-015;
 * contracts/rutas-http.md → "Correos"). Usa el mismo token y la misma ruta que la recuperación.
 */
class EstablecerContrasena extends Notification
{
    public function __construct(public readonly string $token) {}

    /**
     * @return list<string>
     */
    public function via(User $usuario): array
    {
        return ['mail'];
    }

    public function toMail(User $usuario): MailMessage
    {
        $minutos = config('auth.passwords.users.expire');

        return (new MailMessage)
            ->subject('Te damos acceso al Gestor de proyectos PMBOK')
            ->greeting("Hola, {$usuario->name}")
            ->line('La PMO te ha dado acceso al Gestor de proyectos PMBOK con el rol de '.$usuario->rol->etiqueta().'.')
            ->line('Para entrar, primero establece tu contraseña con el botón de abajo.')
            ->action('Establecer mi contraseña', route('password.reset', ['token' => $this->token, 'email' => $usuario->email]))
            ->line("El enlace caduca en {$minutos} minutos. Si caduca, pide otro desde \"¿Olvidaste tu contraseña?\" en la pantalla de inicio de sesión o pídeselo a la PMO.")
            ->line('Si no esperabas este correo, ignóralo y avisa a la PMO.')
            ->salutation('Un saludo, la PMO');
    }
}
