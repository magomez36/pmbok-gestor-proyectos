<?php

use App\Http\Controllers\Acceso\SesionController;
use Illuminate\Support\Facades\Route;

// Spec 002: usuarios, roles, aislamiento y auditoría (contracts/rutas-http.md).
// Las rutas internas usan el grupo de middleware `interno` (research D-09).

Route::middleware('guest')->group(function () {
    Route::get('/iniciar-sesion', [SesionController::class, 'create'])->name('login');
    Route::post('/iniciar-sesion', [SesionController::class, 'store'])->name('login.store');
});

Route::middleware('interno')->group(function () {
    Route::post('/cerrar-sesion', [SesionController::class, 'destroy'])->name('logout');
});
