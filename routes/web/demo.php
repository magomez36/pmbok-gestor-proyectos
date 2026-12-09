<?php

use App\Http\Controllers\Demo\GuiaController;
use Illuminate\Support\Facades\Route;

// Spec 012: guía de uso por rol (contracts/rutas-http.md).

Route::middleware('interno')->group(function () {
    Route::get('/guia', GuiaController::class)->name('demo.guia');
});
