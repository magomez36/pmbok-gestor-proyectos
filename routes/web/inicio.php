<?php

use Illuminate\Support\Facades\Route;

// Spec 004: fase de Inicio (acta de constitución, aprobación del sponsor e interesados;
// specs/004-fase-inicio/contracts/rutas-http.md). Todas las rutas usan el grupo `interno` de la 002.

Route::middleware('interno')->group(function () {
    //
});
