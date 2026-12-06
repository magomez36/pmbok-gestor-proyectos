<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Driver\Exception\BulkWriteException;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

/**
 * @return array<string, array<string, mixed>>
 */
function indicesDe(string $coleccion): array
{
    $indices = [];
    foreach (DB::connection('mongodb')->getMongoDB()->selectCollection($coleccion)->listIndexes() as $indice) {
        $indices[$indice->getName()] = ['clave' => $indice->getKey(), 'unico' => $indice->isUnique(), 'info' => $indice->__debugInfo()];
    }

    return $indices;
}

it('crea los índices de usuarios', function () {
    $indices = indicesDe('users');

    expect($indices['users_email_unique']['clave'])->toBe(['email' => 1])
        ->and($indices['users_email_unique']['unico'])->toBeTrue()
        ->and($indices['users_rol_activo']['clave'])->toBe(['rol' => 1, 'activo' => 1]);
});

it('crea los índices de la bitácora con la fecha descendente al final', function () {
    $indices = indicesDe('auditoria');

    expect($indices['auditoria_ocurrido']['clave'])->toBe(['ocurrido_en' => -1])
        ->and($indices['auditoria_actor']['clave'])->toBe(['actor_id' => 1, 'ocurrido_en' => -1])
        ->and($indices['auditoria_accion']['clave'])->toBe(['accion' => 1, 'ocurrido_en' => -1])
        ->and($indices['auditoria_tipo']['clave'])->toBe(['elemento_tipo' => 1, 'ocurrido_en' => -1])
        ->and($indices['auditoria_elemento']['clave'])->toBe(['elemento_tipo' => 1, 'elemento_id' => 1, 'ocurrido_en' => -1])
        ->and($indices['auditoria_proyecto']['clave'])->toBe(['proyecto_id' => 1, 'ocurrido_en' => -1]);
});

it('crea los índices de los tokens de recuperación, con caducidad automática', function () {
    $indices = indicesDe('password_reset_tokens');

    expect($indices['password_reset_tokens_email']['clave'])->toBe(['email' => 1])
        ->and($indices['password_reset_tokens_ttl']['clave'])->toBe(['created_at' => 1])
        ->and($indices['password_reset_tokens_ttl']['info']['expireAfterSeconds'] ?? null)->toBe(3600);
});

it('guarda la fecha del token como fecha de MongoDB, para que el índice TTL funcione', function () {
    $usuario = User::factory()->create();
    Password::broker()->getRepository()->create($usuario);

    $documento = DB::connection('mongodb')->getMongoDB()->selectCollection('password_reset_tokens')->findOne();

    expect($documento['created_at'])->toBeInstanceOf(UTCDateTime::class);
});

it('rechaza un correo duplicado a nivel de base de datos', function () {
    User::factory()->create(['email' => 'ana@pmbok.local']);

    DB::connection('mongodb')->getMongoDB()->selectCollection('users')
        ->insertOne(['email' => 'ana@pmbok.local', 'name' => 'Duplicada']);
})->throws(BulkWriteException::class);
