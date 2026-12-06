<?php

namespace Database\Seeders\Portafolio;

use App\Services\Portafolio\Fases\CatalogoInicial;
use Illuminate\Database\Seeder;

/**
 * Catálogo inicial de entregables por fase, indicadores y catálogos de valores (spec 003, research
 * D-12). En todos los entornos e idempotente. La migración de datos usa el mismo servicio; este
 * seeder sirve a los tests (TruncaMongo vacía las colecciones) y a `db:seed`.
 */
class CatalogoInicialSeeder extends Seeder
{
    public function run(CatalogoInicial $catalogo): void
    {
        $catalogo->sembrar();
    }
}
