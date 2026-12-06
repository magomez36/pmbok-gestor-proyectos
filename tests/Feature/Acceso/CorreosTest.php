<?php

use App\Models\User;
use App\Notifications\Acceso\EstablecerContrasena;
use App\Notifications\Acceso\RestablecerContrasena;

function correoRenderizado(object $notificacion, User $usuario): array
{
    $mensaje = $notificacion->toMail($usuario);

    return [$mensaje, (string) $mensaje->render()];
}

it('redacta en español el correo de recuperación', function () {
    $usuario = User::factory()->make(['name' => 'Ana Torres', 'email' => 'ana@pmbok.local']);

    [$mensaje, $html] = correoRenderizado(new RestablecerContrasena('token-123'), $usuario);

    expect($mensaje->subject)->toBe('Restablece tu contraseña · Gestor de proyectos PMBOK')
        ->and($mensaje->actionText)->toBe('Restablecer contraseña')
        ->and($mensaje->actionUrl)->toBe(route('password.reset', ['token' => 'token-123', 'email' => 'ana@pmbok.local']))
        ->and($html)->toContain('Hola, Ana Torres')
        ->and($html)->toContain('60 minutos')
        ->and($html)->toContain('Si no lo pediste, ignora este correo: tu contraseña no cambiará.')
        ->and($html)->toContain('Gestor de proyectos PMBOK')
        ->and($html)->not->toContain('Regards')
        ->and($html)->not->toContain('trouble clicking');
});

it('redacta en español el correo para establecer la primera contraseña', function () {
    $usuario = User::factory()->gerente()->make(['name' => 'Carlos Ruiz', 'email' => 'carlos@pmbok.local']);

    [$mensaje, $html] = correoRenderizado(new EstablecerContrasena('token-456'), $usuario);

    expect($mensaje->subject)->toBe('Te damos acceso al Gestor de proyectos PMBOK')
        ->and($mensaje->actionText)->toBe('Establecer mi contraseña')
        ->and($mensaje->actionUrl)->toBe(route('password.reset', ['token' => 'token-456', 'email' => 'carlos@pmbok.local']))
        ->and($html)->toContain('Hola, Carlos Ruiz')
        ->and($html)->toContain('Gerente de proyecto')
        ->and($html)->toContain('60 minutos')
        ->and($html)->toContain('¿Olvidaste tu contraseña?')
        ->and($html)->toContain('Si no esperabas este correo, ignóralo y avisa a la PMO.')
        ->and($html)->not->toContain('trouble clicking');
});
