<?php

use App\Http\Controllers\Cmi\CuadroGeneralController;
use App\Http\Controllers\Cmi\CuadroProyectoController;
use App\Http\Controllers\Cmi\SatisfaccionController;
use Illuminate\Support\Facades\Route;

// Specs 005 y 010: cuadros de mando (contracts/rutas-http.md de cada una).

Route::middleware('interno')->group(function () {
    Route::get('/cuadro-de-mando', CuadroGeneralController::class)->name('cmi.index');
    Route::get('/proyectos/{proyecto}/cuadro-de-mando', CuadroProyectoController::class)->name('cmi.proyecto');

    Route::get('/proyectos/{proyecto}/cuadro-de-mando/satisfaccion', [SatisfaccionController::class, 'create'])->name('cmi.satisfaccion.create');
    Route::post('/proyectos/{proyecto}/cuadro-de-mando/satisfaccion', [SatisfaccionController::class, 'store'])->name('cmi.satisfaccion.store');
});
