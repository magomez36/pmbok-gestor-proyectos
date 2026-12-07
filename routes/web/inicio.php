<?php

use App\Http\Controllers\Inicio\ActaConstitucionController;
use App\Http\Controllers\Inicio\AprobacionActaController;
use App\Http\Controllers\Inicio\InteresadoController;
use Illuminate\Support\Facades\Route;

// Spec 004: fase de Inicio (acta de constitución, aprobación del sponsor e interesados;
// specs/004-fase-inicio/contracts/rutas-http.md). Todas las rutas usan el grupo `interno` de la 002.

Route::middleware('interno')->prefix('/proyectos/{proyecto}')->name('inicio.')->group(function () {
    // Acta de constitución (historias 1 y 2).
    Route::get('/acta', [ActaConstitucionController::class, 'show'])->name('acta.show');
    Route::get('/acta/crear', [ActaConstitucionController::class, 'create'])->name('acta.create');
    Route::post('/acta', [ActaConstitucionController::class, 'store'])->name('acta.store');
    Route::get('/acta/editar', [ActaConstitucionController::class, 'edit'])->name('acta.edit');
    Route::put('/acta', [ActaConstitucionController::class, 'update'])->name('acta.update');
    Route::get('/acta/aprobar', [AprobacionActaController::class, 'create'])->name('acta.aprobacion.create');
    Route::post('/acta/aprobar', [AprobacionActaController::class, 'store'])->name('acta.aprobacion.store');
    Route::get('/acta/retirar-aprobacion', [AprobacionActaController::class, 'confirmarRetirada'])->name('acta.aprobacion.confirmar-retirada');
    Route::post('/acta/retirar-aprobacion', [AprobacionActaController::class, 'retirar'])->name('acta.aprobacion.retirar');

    // Registro de interesados y matriz de poder e interés (historias 3 y 4).
    Route::get('/interesados', [InteresadoController::class, 'index'])->name('interesados.index');
    Route::get('/interesados/crear', [InteresadoController::class, 'create'])->name('interesados.create');
    Route::post('/interesados', [InteresadoController::class, 'store'])->name('interesados.store');
    Route::get('/interesados/{interesado}', [InteresadoController::class, 'show'])->name('interesados.show');
    Route::get('/interesados/{interesado}/editar', [InteresadoController::class, 'edit'])->name('interesados.edit');
    Route::put('/interesados/{interesado}', [InteresadoController::class, 'update'])->name('interesados.update');
    Route::get('/interesados/{interesado}/eliminar', [InteresadoController::class, 'confirmarEliminacion'])->name('interesados.confirmar-eliminacion');
    Route::delete('/interesados/{interesado}', [InteresadoController::class, 'destroy'])->name('interesados.destroy');
});
