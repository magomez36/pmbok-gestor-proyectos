<?php

use Illuminate\Support\Facades\Route;

// Spec 003: portafolio, motor de fases y entregables por fase (contracts/rutas-http.md).
// Todas las rutas son internas: grupo de middleware `interno` de la 002.

Route::middleware('interno')->group(function () {
    //
});
