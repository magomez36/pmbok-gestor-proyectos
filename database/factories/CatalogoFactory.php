<?php

namespace Database\Factories;

use App\Models\Catalogo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Catalogo>
 */
class CatalogoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tipo' => 'catalogo_'.fake()->unique()->numberBetween(1, 99999),
            'nombre' => 'Catálogo de prueba',
            'valores' => [
                ['clave' => 'uno', 'nombre' => 'Uno', 'activo' => true],
                ['clave' => 'dos', 'nombre' => 'Dos', 'activo' => true],
            ],
        ];
    }
}
