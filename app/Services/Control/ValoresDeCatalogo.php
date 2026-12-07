<?php

namespace App\Services\Control;

use App\Models\Catalogo;

/** Nombres de los valores de un catálogo, para formularios y listados (spec 008). */
final class ValoresDeCatalogo
{
    /** @return array<string, string> clave => nombre de los valores activos */
    public static function activos(string $tipo): array
    {
        return array_intersect_key(self::todos($tipo), array_flip(Catalogo::claves($tipo)));
    }

    /** @return array<string, string> clave => nombre, también de los desactivados que siguen en uso */
    public static function todos(string $tipo): array
    {
        return array_column(Catalogo::query()->where('tipo', $tipo)->first()->valores ?? [], 'nombre', 'clave');
    }
}
