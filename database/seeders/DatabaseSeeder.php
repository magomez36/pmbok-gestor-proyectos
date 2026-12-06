<?php

namespace Database\Seeders;

use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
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
    }
}
