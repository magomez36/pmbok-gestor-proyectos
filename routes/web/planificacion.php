<?php

use Illuminate\Support\Facades\Route;

// Spec 006: fase de Planificación y líneas base (specs/006-fase-planificacion/contracts/rutas-http.md).
// Todas las rutas usan el grupo `interno` de la 002.

Route::middleware('interno')->prefix('/proyectos/{proyecto}/planificacion')->name('planificacion.')->group(function () {});
