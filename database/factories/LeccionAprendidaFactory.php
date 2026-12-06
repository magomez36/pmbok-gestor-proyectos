<?php

namespace Database\Factories;

use App\Models\Enums\DominioDesempeno;
use App\Models\Enums\Fase;
use App\Models\LeccionAprendida;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Lección aprendida (contrato de la 003 para la 008 y la 009). Por defecto, sin consolidar.
 *
 * @extends Factory<LeccionAprendida>
 */
class LeccionAprendidaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'fase' => Fase::Ejecucion,
            'titulo' => fake()->randomElement(['Validar los datos de migración antes', 'Demostraciones quincenales al usuario', 'Automatizar las pruebas de regresión']),
            'descripcion' => 'Descubrimos el problema tarde porque no había un punto de control previo.',
            'categoria' => fake()->randomElement(['tecnica', 'gestion', 'equipo', 'interesados', 'calidad']),
            'es_positiva' => fake()->boolean(),
            'recomendacion' => 'Incluir este punto de control en la planificación de los próximos proyectos.',
            'dominios' => [DominioDesempeno::TrabajoProyecto],
            'registrada_por' => ['id' => null, 'nombre' => 'Gerente del proyecto'],
            'registrada_en' => now()->subDays(fake()->numberBetween(1, 20)),
            'consolidada' => false,
        ];
    }

    public function consolidada(): static
    {
        return $this->state(fn () => ['consolidada' => true]);
    }
}
