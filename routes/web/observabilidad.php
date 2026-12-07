<?php

use App\Http\Controllers\Observabilidad\MetricasController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Spec 011: GET /metrics en formato Prometheus (contracts/metricas-http.md). Lo lee Prometheus o
// Grafana Cloud con un bearer token: sin sesión, cookies ni CSRF (research D-09).
Route::get('/metrics', MetricasController::class)
    ->name('observabilidad.metricas')
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
        AuthenticateSession::class,
        'auth.session',
    ]);
