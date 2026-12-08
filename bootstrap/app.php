<?php

use App\Http\Middleware\Observabilidad\MedirPeticiones;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Spec 011 (research D-27): Render termina TLS y reenvía por HTTP; solo se llega al contenedor
        // a través de su proxy. Se confía solo en X-Forwarded-For (IP) y X-Forwarded-Proto (HTTPS): el host
        // sale de la cabecera Host, así que un X-Forwarded-Host del cliente no cambia los enlaces absolutos.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );

        // Spec 011 (contracts/metricas-http.md): mide todas las peticiones, también los 404 sin ruta.
        $middleware->append(MedirPeticiones::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
