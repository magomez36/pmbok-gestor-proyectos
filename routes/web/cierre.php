<?php

use App\Http\Controllers\Cierre\AceptacionController;
use App\Http\Controllers\Cierre\AprobacionController;
use App\Http\Controllers\Cierre\BibliotecaController;
use App\Http\Controllers\Cierre\InformeController;
use App\Http\Controllers\Cierre\LeccionesController;
use App\Http\Controllers\Cierre\ResumenController;
use Illuminate\Support\Facades\Route;

// Spec 009: fase de Cierre (specs/009-fase-cierre/contracts/rutas-http.md). Todas las rutas usan el grupo `interno`.

Route::middleware('interno')->group(function () {
    Route::get('/lecciones-aprendidas', BibliotecaController::class)->name('cierre.biblioteca');

    Route::prefix('/proyectos/{proyecto}/cierre')->name('cierre.')->group(function () {
        Route::get('/', ResumenController::class)->name('resumen');

        Route::get('/aceptacion', [AceptacionController::class, 'show'])->name('aceptacion.show');
        Route::post('/aceptacion', [AceptacionController::class, 'store'])->name('aceptacion.store');

        Route::get('/informe', [InformeController::class, 'show'])->name('informe.show');
        Route::get('/informe/editar', [InformeController::class, 'edit'])->name('informe.edit');
        Route::put('/informe', [InformeController::class, 'update'])->name('informe.update');
        Route::post('/informe/aprobacion', [InformeController::class, 'aprobar'])->name('informe.aprobar');
        Route::delete('/informe/aprobacion', [InformeController::class, 'reabrir'])->name('informe.reabrir');

        Route::get('/lecciones', [LeccionesController::class, 'index'])->name('lecciones.index');
        Route::post('/lecciones/consolidacion', [LeccionesController::class, 'consolidar'])->name('lecciones.consolidar');

        Route::get('/aprobacion', [AprobacionController::class, 'show'])->name('aprobacion.show');
        Route::post('/aprobacion', [AprobacionController::class, 'store'])->name('aprobacion.store');
    });
});
