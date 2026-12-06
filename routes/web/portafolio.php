<?php

use App\Http\Controllers\Portafolio\ProyectoController;
use Illuminate\Support\Facades\Route;

// Spec 003: portafolio, motor de fases y entregables por fase (contracts/rutas-http.md).
// Todas las rutas usan el grupo de middleware `interno` de la 002.

Route::middleware('interno')->group(function () {
    Route::get('/proyectos', [ProyectoController::class, 'index'])->name('proyectos.index');
    Route::get('/proyectos/crear', [ProyectoController::class, 'create'])->name('proyectos.create');
    Route::post('/proyectos', [ProyectoController::class, 'store'])->name('proyectos.store');
    Route::get('/proyectos/{proyecto}', [ProyectoController::class, 'show'])->name('proyectos.show');
    Route::get('/proyectos/{proyecto}/editar', [ProyectoController::class, 'edit'])->name('proyectos.edit');
    Route::put('/proyectos/{proyecto}', [ProyectoController::class, 'update'])->name('proyectos.update');
});
