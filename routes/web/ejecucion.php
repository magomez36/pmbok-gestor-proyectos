<?php

use App\Http\Controllers\Ejecucion\CostoController;
use App\Http\Controllers\Ejecucion\EntregableController;
use App\Http\Controllers\Ejecucion\HitoController;
use App\Http\Controllers\Ejecucion\HorasController;
use App\Http\Controllers\Ejecucion\IncidenteController;
use App\Http\Controllers\Ejecucion\ResumenController;
use App\Http\Controllers\Ejecucion\TareaController;
use App\Http\Controllers\Ejecucion\TrabajoController;
use Illuminate\Support\Facades\Route;

// Spec 007: fase de Ejecución (specs/007-fase-ejecucion/contracts/rutas-http.md). Todas las rutas usan el grupo `interno`.

Route::middleware('interno')->prefix('/proyectos/{proyecto}/ejecucion')->name('ejecucion.')->group(function () {
    Route::get('/', ResumenController::class)->name('resumen');

    Route::get('/tareas', [TareaController::class, 'index'])->name('tareas.index');
    Route::get('/tareas/crear', [TareaController::class, 'create'])->name('tareas.create');
    Route::post('/tareas', [TareaController::class, 'store'])->name('tareas.store');
    Route::post('/tareas/desde-cronograma', [TareaController::class, 'generar'])->name('tareas.generar');
    Route::get('/tareas/{tarea}/editar', [TareaController::class, 'edit'])->name('tareas.edit');
    Route::put('/tareas/{tarea}', [TareaController::class, 'update'])->name('tareas.update');
    Route::patch('/tareas/{tarea}/estado', [TareaController::class, 'mover'])->name('tareas.mover');
    Route::delete('/tareas/{tarea}', [TareaController::class, 'destroy'])->name('tareas.destroy');

    Route::get('/hitos', [HitoController::class, 'index'])->name('hitos.index');
    Route::get('/hitos/{actividad}/editar', [HitoController::class, 'edit'])->name('hitos.edit');
    Route::put('/hitos/{actividad}', [HitoController::class, 'update'])->name('hitos.update');

    Route::get('/trabajo', TrabajoController::class)->name('trabajo.index');
    Route::get('/horas/crear', [HorasController::class, 'create'])->name('horas.create');
    Route::post('/horas', [HorasController::class, 'store'])->name('horas.store');
    Route::get('/horas/{registro}/editar', [HorasController::class, 'edit'])->name('horas.edit');
    Route::put('/horas/{registro}', [HorasController::class, 'update'])->name('horas.update');
    Route::delete('/horas/{registro}', [HorasController::class, 'destroy'])->name('horas.destroy');
    Route::get('/costos/crear', [CostoController::class, 'create'])->name('costos.create');
    Route::post('/costos', [CostoController::class, 'store'])->name('costos.store');
    Route::get('/costos/{costo}/editar', [CostoController::class, 'edit'])->name('costos.edit');
    Route::put('/costos/{costo}', [CostoController::class, 'update'])->name('costos.update');
    Route::delete('/costos/{costo}', [CostoController::class, 'destroy'])->name('costos.destroy');

    Route::get('/incidentes', [IncidenteController::class, 'index'])->name('incidentes.index');
    Route::get('/incidentes/crear', [IncidenteController::class, 'create'])->name('incidentes.create');
    Route::post('/incidentes', [IncidenteController::class, 'store'])->name('incidentes.store');
    Route::get('/incidentes/{incidente}/editar', [IncidenteController::class, 'edit'])->name('incidentes.edit');
    Route::put('/incidentes/{incidente}', [IncidenteController::class, 'update'])->name('incidentes.update');
    Route::patch('/incidentes/{incidente}/estado', [IncidenteController::class, 'estado'])->name('incidentes.estado');

    Route::get('/entregables', [EntregableController::class, 'index'])->name('entregables.index');
    Route::get('/entregables/crear', [EntregableController::class, 'create'])->name('entregables.create');
    Route::post('/entregables', [EntregableController::class, 'store'])->name('entregables.store');
    Route::get('/entregables/{entregable}/editar', [EntregableController::class, 'edit'])->name('entregables.edit');
    Route::put('/entregables/{entregable}', [EntregableController::class, 'update'])->name('entregables.update');
    Route::delete('/entregables/{entregable}', [EntregableController::class, 'destroy'])->name('entregables.destroy');
    Route::post('/entregables/{entregable}/presentacion', [EntregableController::class, 'presentar'])->name('entregables.presentar');
    Route::get('/entregables/{entregable}/decision', [EntregableController::class, 'decision'])->name('entregables.decision.create');
    Route::post('/entregables/{entregable}/decision', [EntregableController::class, 'decidir'])->name('entregables.decision.store');
});
