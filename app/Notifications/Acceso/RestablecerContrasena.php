<?php

namespace App\Notifications\Acceso;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Correo de recuperación de contraseña en español (spec 002, FR-011; contracts/rutas-http.md → "Correos"). */
class RestablecerContrasena extends Notification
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
            ->subject('Restablece tu contraseña · Gestor de proyectos PMBOK')
            ->greeting("Hola, {$usuario->name}")
            ->line('Hemos recibido una petición para restablecer la contraseña de tu cuenta en el Gestor de proyectos PMBOK.')
            ->action('Restablecer contraseña', route('password.reset', ['token' => $this->token, 'email' => $usuario->email]))
            ->line("El enlace caduca en {$minutos} minutos y solo se puede usar una vez.")
            ->line('Si no lo pediste, ignora este correo: tu contraseña no cambiará.')
            ->salutation('Un saludo, la PMO');
    }
}
