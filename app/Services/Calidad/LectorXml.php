<?php

namespace App\Services\Calidad;

use SimpleXMLElement;

/**
 * Carga un XML de informe; devuelve null si falta, está vacío o es inválido.
 */
final class LectorXml
{
    public static function cargar(?string $ruta): ?SimpleXMLElement
    {
        if ($ruta === null || ! is_file($ruta) || filesize($ruta) === 0) {
            return null;
        }

        $anterior = libxml_use_internal_errors(true);
        $xml = simplexml_load_file($ruta, SimpleXMLElement::class, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($anterior);

        return $xml === false ? null : $xml;
    }
}
