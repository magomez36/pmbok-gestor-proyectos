<?php

use App\Http\Controllers\Portafolio\FaseController;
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

    // Paso de fase, cierre y retroceso: solo el gerente asignado (habilidad cambiarFase).
    Route::get('/proyectos/{proyecto}/fase/avanzar', [FaseController::class, 'formularioAvance'])->name('proyectos.fase.avanzar.formulario');
    Route::post('/proyectos/{proyecto}/fase/avanzar', [FaseController::class, 'avanzar'])->name('proyectos.fase.avanzar');
    Route::get('/proyectos/{proyecto}/fase/retroceder', [FaseController::class, 'confirmarRetroceso'])->name('proyectos.fase.retroceder.confirmar');
    Route::post('/proyectos/{proyecto}/fase/retroceder', [FaseController::class, 'retroceder'])->name('proyectos.fase.retroceder');
});
