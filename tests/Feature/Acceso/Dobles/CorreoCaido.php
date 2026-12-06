<?php

namespace Tests\Feature\Acceso\Dobles;

use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Testing\Fakes\NotificationFake;
use RuntimeException;

/** Simula que el servidor de correo no responde: cualquier envío lanza una excepción. */
class CorreoCaido extends NotificationFake
{
    public static function activar(): void
    {
        Notification::swap(new self);
    }

    public function send($notifiables, $notification): void
    {
        throw new RuntimeException('El servidor de correo no responde');
    }

    public function sendNow($notifiables, $notification, ?array $channels = null): void
    {
        throw new RuntimeException('El servidor de correo no responde');
    }
}
