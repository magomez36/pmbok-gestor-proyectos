<?php

namespace Tests\Support;

use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;

/**
 * Aislamiento entre tests con MongoDB (spec 002, research D-24).
 *
 * La primera vez en cada ejecución aplica `migrate:fresh` (borra la base de datos de pruebas y crea
 * los índices); antes de cada test vacía todas las colecciones salvo `migrations`, conservando los
 * índices. La lista de colecciones se lee en cada test porque MongoDB las crea al insertar.
 *
 * No se usan los traits de Laravel: `RefreshDatabase` envuelve cada test en una transacción y los
 * Services abren las suyas (MongoDB no admite transacciones anidadas), y `DatabaseTruncation`
 * llama a operaciones de claves foráneas que el driver de MongoDB no implementa.
 *
 * Uso en cada archivo de tests: `uses(TruncaMongo::class);`
 */
trait TruncaMongo
{
    protected function setUpTruncaMongo(): void
    {
        if (! RefreshDatabaseState::$migrated) {
            $this->artisan('migrate:fresh', ['--database' => 'mongodb']);
            // migrate:fresh desconecta el cliente y las transacciones no reconectan solas: conexión nueva.
            DB::purge('mongodb');
            RefreshDatabaseState::$migrated = true;
        }

        $baseDatos = DB::connection('mongodb')->getMongoDB();

        foreach ($baseDatos->listCollectionNames() as $coleccion) {
            if ($coleccion !== 'migrations' && ! str_starts_with($coleccion, 'system.')) {
                $baseDatos->selectCollection($coleccion)->deleteMany([]);
            }
        }
    }
}
