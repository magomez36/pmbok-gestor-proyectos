<?php

use App\Http\Controllers\Cmi\CatalogoController;
use App\Http\Controllers\Cmi\CuadroGeneralController;
use App\Http\Controllers\Cmi\CuadroProyectoController;
use App\Http\Controllers\Cmi\ExportacionController;
use App\Http\Controllers\Cmi\IndicadorController;
use App\Http\Controllers\Cmi\SatisfaccionController;
use Illuminate\Support\Facades\Route;

// Specs 005 y 010: cuadros de mando (contracts/rutas-http.md de cada una).

Route::middleware('interno')->group(function () {
    Route::get('/cuadro-de-mando', CuadroGeneralController::class)->name('cmi.index');
    Route::get('/proyectos/{proyecto}/cuadro-de-mando', CuadroProyectoController::class)->name('cmi.proyecto');

    Route::get('/cuadro-de-mando/exportar/{formato}', [ExportacionController::class, 'general'])->whereIn('formato', ['pdf', 'xlsx'])->name('cmi.exportar');
    Route::get('/proyectos/{proyecto}/cuadro-de-mando/exportar/{formato}', [ExportacionController::class, 'proyecto'])->whereIn('formato', ['pdf', 'xlsx'])->name('cmi.proyecto.exportar');

    Route::get('/proyectos/{proyecto}/cuadro-de-mando/satisfaccion', [SatisfaccionController::class, 'create'])->name('cmi.satisfaccion.create');
    Route::post('/proyectos/{proyecto}/cuadro-de-mando/satisfaccion', [SatisfaccionController::class, 'store'])->name('cmi.satisfaccion.store');

    // Configuración, solo el Superadmin. Las URL usan la clave del indicador y el tipo del catálogo.
    Route::prefix('/cuadro-de-mando')->name('cmi.')->group(function () {
        Route::get('/indicadores', [IndicadorController::class, 'index'])->name('indicadores.index');
        Route::get('/indicadores/{indicador:clave}', [IndicadorController::class, 'edit'])->name('indicadores.edit');
        Route::put('/indicadores/{indicador:clave}', [IndicadorController::class, 'update'])->name('indicadores.update');

        Route::get('/catalogos', [CatalogoController::class, 'index'])->name('catalogos.index');
        Route::get('/catalogos/{catalogo:tipo}/valores', [CatalogoController::class, 'create'])->name('catalogos.valores.create');
        Route::post('/catalogos/{catalogo:tipo}/valores', [CatalogoController::class, 'store'])->name('catalogos.valores.store');
        Route::get('/catalogos/{catalogo:tipo}/valores/{valor}', [CatalogoController::class, 'edit'])->name('catalogos.valores.edit');
        Route::put('/catalogos/{catalogo:tipo}/valores/{valor}', [CatalogoController::class, 'update'])->name('catalogos.valores.update');
    });
});
