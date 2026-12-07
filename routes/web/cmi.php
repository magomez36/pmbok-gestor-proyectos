<?php

use App\Http\Controllers\Cmi\CuadroGeneralController;
use App\Http\Controllers\Cmi\CuadroProyectoController;
use Illuminate\Support\Facades\Route;

// Spec 005: cuadros de mando, solo lectura (contracts/rutas-http.md).

Route::middleware('interno')->group(function () {
    Route::get('/cuadro-de-mando', CuadroGeneralController::class)->name('cmi.index');
    Route::get('/proyectos/{proyecto}/cuadro-de-mando', CuadroProyectoController::class)->name('cmi.proyecto');
});
