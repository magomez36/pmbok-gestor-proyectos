<?php

use App\Http\Controllers\Diseno\CatalogoController;
use Illuminate\Support\Facades\Route;

// Sistema de diseño: catálogo vivo de los componentes (docs/sistema-de-diseno.md). Solo con sesión.
// Los formularios del catálogo son de demostración: no guardan nada ni escriben en la bitácora.
Route::middleware('interno')->group(function () {
    Route::get('/sistema-de-diseno', [CatalogoController::class, 'index'])->name('diseno.catalogo');
    Route::post('/sistema-de-diseno/formulario', [CatalogoController::class, 'validar'])->name('diseno.validar');
    Route::post('/sistema-de-diseno/confirmacion', [CatalogoController::class, 'confirmar'])->name('diseno.confirmar');
});
