<?php

use App\Http\Controllers\Control\AnalisisCambioController;
use App\Http\Controllers\Control\CambioController;
use App\Http\Controllers\Control\DecisionCambioController;
use App\Http\Controllers\Control\LeccionController;
use App\Http\Controllers\Control\LineaBaseController;
use App\Http\Controllers\Control\RiesgoController;
use App\Http\Controllers\Control\ValorGanadoController;
use Illuminate\Support\Facades\Route;

// Spec 008: seguimiento, control y cambios (specs/008-seguimiento-control/contracts/rutas-http.md).

Route::middleware('interno')->prefix('/proyectos/{proyecto}/control')->name('control.')->group(function () {
    Route::get('/valor-ganado', [ValorGanadoController::class, 'show'])->name('valor-ganado.show');
    Route::post('/valor-ganado', [ValorGanadoController::class, 'store'])->name('valor-ganado.store');

    Route::get('/cambios', [CambioController::class, 'index'])->name('cambios.index');
    Route::get('/cambios/crear', [CambioController::class, 'create'])->name('cambios.create');
    Route::post('/cambios', [CambioController::class, 'store'])->name('cambios.store');
    Route::get('/cambios/{cambio}', [CambioController::class, 'show'])->name('cambios.show');
    Route::get('/cambios/{cambio}/editar', [CambioController::class, 'edit'])->name('cambios.edit');
    Route::put('/cambios/{cambio}', [CambioController::class, 'update'])->name('cambios.update');
    Route::get('/cambios/{cambio}/analisis', [AnalisisCambioController::class, 'edit'])->name('cambios.analisis.edit');
    Route::put('/cambios/{cambio}/analisis', [AnalisisCambioController::class, 'update'])->name('cambios.analisis.update');
    Route::get('/cambios/{cambio}/aprobar', [DecisionCambioController::class, 'aprobacion'])->name('cambios.aprobar.create');
    Route::post('/cambios/{cambio}/aprobar', [DecisionCambioController::class, 'aprobar'])->name('cambios.aprobar.store');
    Route::get('/cambios/{cambio}/rechazar', [DecisionCambioController::class, 'rechazo'])->name('cambios.rechazar.create');
    Route::post('/cambios/{cambio}/rechazar', [DecisionCambioController::class, 'rechazar'])->name('cambios.rechazar.store');

    Route::get('/lineas-base', [LineaBaseController::class, 'index'])->name('lineas-base.index');
    Route::get('/lineas-base/{linea}', [LineaBaseController::class, 'show'])->name('lineas-base.show');

    Route::get('/riesgos', [RiesgoController::class, 'index'])->name('riesgos.index');
    Route::get('/riesgos/{riesgo}/seguimiento', [RiesgoController::class, 'create'])->name('riesgos.seguimiento.create');
    Route::post('/riesgos/{riesgo}/seguimiento', [RiesgoController::class, 'store'])->name('riesgos.seguimiento.store');

    Route::get('/lecciones', [LeccionController::class, 'index'])->name('lecciones.index');
    Route::get('/lecciones/crear', [LeccionController::class, 'create'])->name('lecciones.create');
    Route::post('/lecciones', [LeccionController::class, 'store'])->name('lecciones.store');
    Route::get('/lecciones/{leccion}/editar', [LeccionController::class, 'edit'])->name('lecciones.edit');
    Route::put('/lecciones/{leccion}', [LeccionController::class, 'update'])->name('lecciones.update');
});
