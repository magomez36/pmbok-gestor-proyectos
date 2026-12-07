<?php

use App\Services\Portafolio\Fases\CatalogoInicial;
use Illuminate\Database\Migrations\Migration;

/**
 * Migración de datos: siembra el catálogo inicial en todos los entornos, también en producción
 * (spec 003, research D-12). Es idempotente y no pisa los cambios del Superadmin. No se deshace:
 * borrar el catálogo dejaría proyectos sin entregables de fase.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        app(CatalogoInicial::class)->sembrar();
    }

    public function down(): void
    {
        // Sin efecto a propósito (ver arriba).
    }
};
