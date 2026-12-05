<?php

use App\Http\Controllers\Estado\EstadoController;
use Illuminate\Support\Facades\Route;

// Spec 001: página de estado del sistema (contracts/estado-http.md).
Route::redirect('/', '/estado');
Route::get('/estado', [EstadoController::class, 'index'])->name('estado');
Route::get('/estado.json', [EstadoController::class, 'json'])->name('estado.json');
