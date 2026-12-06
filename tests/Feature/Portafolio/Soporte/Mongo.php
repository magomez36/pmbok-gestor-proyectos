<?php

namespace Tests\Feature\Portafolio\Soporte;

use Illuminate\Support\Facades\DB;
use MongoDB\BSON\ObjectId;

/**
 * Ayudas de los tests de la spec 003 para inspeccionar MongoDB directamente.
 */
final class Mongo
{
    /**
     * Índices de una colección por nombre.
     *
     * @return array<string, array{clave: array<string, mixed>, unico: bool, info: array<string, mixed>}>
     */
    public static function indices(string $coleccion): array
    {
        $indices = [];

        foreach (DB::connection('mongodb')->getMongoDB()->selectCollection($coleccion)->listIndexes() as $indice) {
            $indices[$indice->getName()] = ['clave' => $indice->getKey(), 'unico' => $indice->isUnique(), 'info' => $indice->__debugInfo()];
        }

        return $indices;
    }

    /**
     * Documento crudo, tal como está guardado.
     *
     * @return array<string, mixed>|null
     */
    public static function documento(string $coleccion, mixed $id): ?array
    {
        $documento = DB::connection('mongodb')->getMongoDB()->selectCollection($coleccion)
            ->findOne(['_id' => new ObjectId((string) $id)], ['typeMap' => ['root' => 'array', 'document' => 'array', 'array' => 'array']]);

        return $documento === null ? null : (array) $documento;
    }

    /**
     * @param  array<string, mixed>  $filtro
     */
    public static function contar(string $coleccion, array $filtro = []): int
    {
        return DB::connection('mongodb')->getMongoDB()->selectCollection($coleccion)->countDocuments($filtro);
    }
}
