<?php

namespace App\Services\Inicio;

/**
 * Listas escritas un elemento por línea, como los supuestos y las restricciones del acta (spec 004,
 * research D-12): no hace falta un componente de lista editable ni JavaScript.
 */
final class ListaDeLineas
{
    /** @return list<string> */
    public static function desdeTexto(?string $texto): array
    {
        $lineas = preg_split('/\R/u', (string) $texto) ?: [];

        return array_values(array_filter(array_map('trim', $lineas), fn (string $linea) => $linea !== ''));
    }

    /** @param  list<string>  $lista */
    public static function aTexto(array $lista): string
    {
        return implode("\n", $lista);
    }
}
