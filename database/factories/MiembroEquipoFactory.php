<?php

namespace Database\Factories;

use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Miembro del equipo (contrato de la 003 para la 006).
 *
 * @extends Factory<MiembroEquipo>
 */
class MiembroEquipoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'nombre' => fake()->name(),
            'rol' => fake()->randomElement(['Analista funcional', 'Desarrollador backend', 'Desarrolladora frontend', 'Analista de calidad', 'Diseñadora UX']),
            'correo' => fake()->safeEmail(),
            'dedicacion_porcentaje' => fake()->randomElement([25, 50, 75, 100]),
            'costo_hora_centavos' => fake()->randomElement([1800, 2200, 2500, 3000, 3500]),
            'fecha_alta' => now()->subMonths(2)->startOfDay(),
            'fecha_baja' => null,
            'capacitaciones' => [],
        ];
    }

    public function dadoDeBaja(): static
    {
        return $this->state(fn () => ['fecha_baja' => now()->subDays(10)->startOfDay()]);
    }

    public function conCapacitaciones(int $cantidad): static
    {
        return $this->state(fn () => ['capacitaciones' => array_map(fn (int $i) => [
            'nombre' => fake()->randomElement(['Scrum para equipos', 'Pruebas automatizadas', 'Seguridad en aplicaciones web', 'Accesibilidad WCAG 2.2']),
            'horas' => (float) fake()->randomElement([4, 8, 12, 16]),
            'fecha' => now()->subDays(10 * $i)->toDateString(),
        ], range(1, $cantidad))]);
    }
}
