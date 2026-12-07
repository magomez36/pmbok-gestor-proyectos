<?php

namespace App\Services\Planificacion;

/**
 * Textos de "qué lo impide" al eliminar algo que otros registros referencian (spec 006, FR-006, FR-010, FR-015;
 * research D-19): "es responsable de 1 actividad y 2 riesgos; tiene 1 asignación RACI".
 */
final class Referencias
{
    /** "2 riesgos", o null si no hay ninguno. */
    public static function texto(int $cantidad, string $singular, string $plural): ?string
    {
        return $cantidad === 0 ? null : EntregablesPlanificacion::plural($cantidad, $singular, $plural);
    }

    /**
     * @param  array<string, list<string>|array<int, string>>  $porVerbo  verbo => cosas ("tiene" => ["1 hijo"])
     */
    public static function frase(array $porVerbo): string
    {
        $partes = [];
        foreach ($porVerbo as $verbo => $cosas) {
            $partes[] = $verbo.' '.self::lista(array_values($cosas));
        }

        return implode('; ', $partes);
    }

    /** @param  list<string>  $cosas */
    public static function lista(array $cosas, string $conjuncion = ' y '): string
    {
        $ultima = array_pop($cosas);

        return $cosas === [] ? (string) $ultima : implode(', ', $cosas).$conjuncion.$ultima;
    }
}
