<?php

use App\Http\Controllers\Acceso\AuditoriaController;
use App\Http\Controllers\Acceso\EnlaceUsuarioController;
use App\Http\Controllers\Acceso\EstadoUsuarioController;
use App\Http\Controllers\Acceso\InicioController;
use App\Http\Controllers\Acceso\RecuperacionController;
use App\Http\Controllers\Acceso\RestablecimientoController;
use App\Http\Controllers\Acceso\SesionController;
use App\Http\Controllers\Acceso\UsuarioController;
use Illuminate\Support\Facades\Route;

// Spec 002: usuarios, roles, aislamiento y auditoría (contracts/rutas-http.md).
// Las rutas internas usan el grupo de middleware `interno` (research D-09).

Route::middleware('guest')->group(function () {
    Route::get('/iniciar-sesion', [SesionController::class, 'create'])->name('login');
    Route::post('/iniciar-sesion', [SesionController::class, 'store'])->name('login.store');

    Route::get('/recuperar-contrasena', [RecuperacionController::class, 'create'])->name('password.request');
    Route::post('/recuperar-contrasena', [RecuperacionController::class, 'store'])->name('password.email');
    Route::get('/restablecer-contrasena/{token}', [RestablecimientoController::class, 'create'])->name('password.reset');
    Route::post('/restablecer-contrasena', [RestablecimientoController::class, 'store'])->name('password.store');
});

Route::middleware('interno')->group(function () {
    Route::get('/', InicioController::class)->name('inicio');
    Route::post('/cerrar-sesion', [SesionController::class, 'destroy'])->name('logout');
});

Route::middleware('interno')->group(function () {
    Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
    Route::get('/usuarios/crear', [UsuarioController::class, 'create'])->name('usuarios.create');
    Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
    Route::get('/usuarios/{usuario}/editar', [UsuarioController::class, 'edit'])->name('usuarios.edit');
    Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
    Route::get('/usuarios/{usuario}/desactivar', [EstadoUsuarioController::class, 'confirmar'])->name('usuarios.desactivar.confirmar');
    Route::post('/usuarios/{usuario}/desactivar', [EstadoUsuarioController::class, 'desactivar'])->name('usuarios.desactivar');
    Route::post('/usuarios/{usuario}/reactivar', [EstadoUsuarioController::class, 'reactivar'])->name('usuarios.reactivar');
    Route::post('/usuarios/{usuario}/reenviar-enlace', EnlaceUsuarioController::class)->name('usuarios.reenviar-enlace');
});

Route::middleware('interno')->group(function () {
    // Bitácora de solo lectura: no existen rutas para modificar ni borrar entradas (FR-026).
    Route::get('/auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');
    Route::get('/auditoria/{registro}', [AuditoriaController::class, 'show'])->name('auditoria.show');
});
