<?php

namespace Database\Seeders;

use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Illuminate\Database\Seeder;

/**
 * Seeder raíz. Cada spec registra aquí sus seeders (los de contratos, en la spec 003;
 * los de demostración, en la 012).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Spec 002: usuarios de prueba, solo en local y testing (research D-26).
        $this->call(UsuariosDePruebaSeeder::class);

        // Spec 003: catálogo inicial de entregables, indicadores y valores, en todos los entornos (research D-12).
        $this->call(CatalogoInicialSeeder::class);

        // Spec 003: 5 proyectos de demostración, solo en local y testing (research D-18).
        $this->call(ProyectosDemostracionSeeder::class);
    }
}
