<?php

namespace Database\Factories;

use App\Models\PartidaPresupuesto;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Partida del presupuesto (contrato de la 003 para la 006).
 *
 * @extends Factory<PartidaPresupuesto>
 */
class PartidaPresupuestoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categoria = fake()->randomElement(['personal', 'equipos', 'software', 'servicios', 'capacitacion']);

        return [
            'proyecto_id' => Proyecto::factory(),
            'categoria' => $categoria,
            'descripcion' => match ($categoria) {
                'personal' => 'Horas del equipo de desarrollo',
                'equipos' => 'Servidores y equipos de prueba',
                'software' => 'Licencias de herramientas',
                'servicios' => 'Consultoría externa',
                default => 'Capacitación del equipo',
            },
            'monto_centavos' => fake()->numberBetween(10, 200) * 100_000,
            'actividad_id' => null,
            'es_reserva' => false,
        ];
    }
}
