<?php

use App\Http\Controllers\Estado\EstadoController;
use Illuminate\Support\Facades\Route;

// Spec 001: página de estado del sistema (contracts/estado-http.md).
// La raíz `/` pasó a la spec 002 (routes/web/acceso.php, research D-20).
Route::get('/estado', [EstadoController::class, 'index'])->name('estado');
Route::get('/estado.json', [EstadoController::class, 'json'])->name('estado.json');
