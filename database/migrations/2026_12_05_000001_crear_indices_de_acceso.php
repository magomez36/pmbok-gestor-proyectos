<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

/**
 * Índices de usuarios, bitácora y tokens de recuperación (spec 002, data-model.md; research D-25).
 * Las colecciones de MongoDB se crean solas al insertar; aquí solo se crean los índices.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('users', function (Blueprint $coleccion) {
            $coleccion->unique(['email' => 1], 'users_email_unique');
            $coleccion->index(['rol' => 1, 'activo' => 1], 'users_rol_activo');
        });

        Schema::connection('mongodb')->table('auditoria', function (Blueprint $coleccion) {
            $coleccion->index(['ocurrido_en' => -1], 'auditoria_ocurrido');
            $coleccion->index(['actor_id' => 1, 'ocurrido_en' => -1], 'auditoria_actor');
            $coleccion->index(['accion' => 1, 'ocurrido_en' => -1], 'auditoria_accion');
            // Filtro por tipo ordenado por fecha: con elemento_id en medio habría que ordenar en memoria.
            $coleccion->index(['elemento_tipo' => 1, 'ocurrido_en' => -1], 'auditoria_tipo');
            $coleccion->index(['elemento_tipo' => 1, 'elemento_id' => 1, 'ocurrido_en' => -1], 'auditoria_elemento');
            $coleccion->index(['proyecto_id' => 1, 'ocurrido_en' => -1], 'auditoria_proyecto');
        });

        Schema::connection('mongodb')->table('password_reset_tokens', function (Blueprint $coleccion) {
            $coleccion->index(['email' => 1], 'password_reset_tokens_email');
            // Limpieza automática de tokens caducados; la caducidad lógica (60 min) la comprueba el broker.
            $coleccion->index(['created_at' => 1], 'password_reset_tokens_ttl', null, ['expireAfterSeconds' => 3600]);
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('users', function (Blueprint $coleccion) {
            $coleccion->dropIndexIfExists('users_email_unique');
            $coleccion->dropIndexIfExists('users_rol_activo');
        });

        Schema::connection('mongodb')->table('auditoria', function (Blueprint $coleccion) {
            foreach (['auditoria_ocurrido', 'auditoria_actor', 'auditoria_accion', 'auditoria_tipo', 'auditoria_elemento', 'auditoria_proyecto'] as $indice) {
                $coleccion->dropIndexIfExists($indice);
            }
        });

        Schema::connection('mongodb')->table('password_reset_tokens', function (Blueprint $coleccion) {
            $coleccion->dropIndexIfExists('password_reset_tokens_email');
            $coleccion->dropIndexIfExists('password_reset_tokens_ttl');
        });
    }
};
