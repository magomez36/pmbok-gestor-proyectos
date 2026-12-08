<?php

use App\Http\Controllers\Planificacion\AlcanceController;
use App\Http\Controllers\Planificacion\AprobacionController;
use App\Http\Controllers\Planificacion\ComunicacionController;
use App\Http\Controllers\Planificacion\CriterioController;
use App\Http\Controllers\Planificacion\CronogramaController;
use App\Http\Controllers\Planificacion\EnfoqueController;
use App\Http\Controllers\Planificacion\EquipoController;
use App\Http\Controllers\Planificacion\PresupuestoController;
use App\Http\Controllers\Planificacion\RaciController;
use App\Http\Controllers\Planificacion\ResumenController;
use App\Http\Controllers\Planificacion\RiesgoController;
use Illuminate\Support\Facades\Route;

// Spec 006: fase de Planificación y líneas base (specs/006-fase-planificacion/contracts/rutas-http.md).
// Todas las rutas usan el grupo `interno` de la 002.

Route::middleware('interno')->prefix('/proyectos/{proyecto}/planificacion')->name('planificacion.')->group(function () {
    Route::get('/', ResumenController::class)->name('resumen');

    // Historia 1: enfoque y equipo.
    Route::get('/enfoque', [EnfoqueController::class, 'edit'])->name('enfoque.edit');
    Route::put('/enfoque', [EnfoqueController::class, 'update'])->name('enfoque.update');

    // Altas, ediciones y bajas con la misma forma (historias 1 a 7).
    $recursos = [
        'equipo' => [EquipoController::class, 'miembro'],
        'alcance' => [AlcanceController::class, 'elemento'],
        'cronograma' => [CronogramaController::class, 'actividad'],
        'presupuesto' => [PresupuestoController::class, 'partida'],
        'riesgos' => [RiesgoController::class, 'riesgo'],
        'comunicaciones' => [ComunicacionController::class, 'comunicacion'],
    ];

    foreach ($recursos as $recurso => [$controlador, $parametro]) {
        Route::get("/{$recurso}", [$controlador, 'index'])->name("{$recurso}.index");
        Route::get("/{$recurso}/crear", [$controlador, 'create'])->name("{$recurso}.create");
        Route::post("/{$recurso}", [$controlador, 'store'])->name("{$recurso}.store");
        Route::get("/{$recurso}/{{$parametro}}/editar", [$controlador, 'edit'])->name("{$recurso}.edit");
        Route::put("/{$recurso}/{{$parametro}}", [$controlador, 'update'])->name("{$recurso}.update");
        Route::delete("/{$recurso}/{{$parametro}}", [$controlador, 'destroy'])->name("{$recurso}.destroy");
    }

    // Historia 5: matriz RACI.
    Route::get('/raci', [RaciController::class, 'index'])->name('raci.index');
    Route::get('/raci/{elemento}/editar', [RaciController::class, 'edit'])->name('raci.edit');
    Route::put('/raci/{elemento}', [RaciController::class, 'update'])->name('raci.update');

    // Historia 8: criterios de calidad y de aceptación (tipo = calidad | aceptacion).
    Route::get('/criterios', [CriterioController::class, 'index'])->name('criterios.index');
    Route::get('/criterios/{tipo}/crear', [CriterioController::class, 'create'])->name('criterios.create');
    Route::post('/criterios/{tipo}', [CriterioController::class, 'store'])->name('criterios.store');
    Route::get('/criterios/{tipo}/{indice}/editar', [CriterioController::class, 'edit'])->whereNumber('indice')->name('criterios.edit');
    Route::put('/criterios/{tipo}/{indice}', [CriterioController::class, 'update'])->whereNumber('indice')->name('criterios.update');
    Route::delete('/criterios/{tipo}/{indice}', [CriterioController::class, 'destroy'])->whereNumber('indice')->name('criterios.destroy');

    // Historia 9: aprobación y congelación de las líneas base.
    Route::get('/aprobacion', [AprobacionController::class, 'create'])->name('aprobacion.create');
    Route::post('/aprobacion', [AprobacionController::class, 'store'])->name('aprobacion.store');
});
