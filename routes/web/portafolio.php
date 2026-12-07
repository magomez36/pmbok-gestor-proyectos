<?php

use App\Http\Controllers\Portafolio\DefinicionEntregableController;
use App\Http\Controllers\Portafolio\EntregableProyectoController;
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

    // Entregables manuales: los completa y reabre el gerente asignado (habilidad gestionarEntregables; research D-29).
    Route::get('/proyectos/{proyecto}/entregables/{clave}/completar', [EntregableProyectoController::class, 'formularioCompletar'])->name('proyectos.entregables.completar.formulario');
    Route::post('/proyectos/{proyecto}/entregables/{clave}/completar', [EntregableProyectoController::class, 'completar'])->name('proyectos.entregables.completar');
    Route::get('/proyectos/{proyecto}/entregables/{clave}/reabrir', [EntregableProyectoController::class, 'formularioReabrir'])->name('proyectos.entregables.reabrir.formulario');
    Route::post('/proyectos/{proyecto}/entregables/{clave}/reabrir', [EntregableProyectoController::class, 'reabrir'])->name('proyectos.entregables.reabrir');

    // Configuración de los entregables de cada fase: solo el Superadmin. Sin ruta de borrado (FR-014).
    Route::get('/configuracion/entregables', [DefinicionEntregableController::class, 'index'])->name('entregables.index');
    Route::get('/configuracion/entregables/crear', [DefinicionEntregableController::class, 'create'])->name('entregables.create');
    Route::post('/configuracion/entregables', [DefinicionEntregableController::class, 'store'])->name('entregables.store');
    Route::get('/configuracion/entregables/{definicion}/editar', [DefinicionEntregableController::class, 'edit'])->name('entregables.edit');
    Route::put('/configuracion/entregables/{definicion}', [DefinicionEntregableController::class, 'update'])->name('entregables.update');
});
