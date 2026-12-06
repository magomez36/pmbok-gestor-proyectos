<?php

namespace Database\Factories;

use App\Models\CostoReal;
use App\Models\Proyecto;
use App\Models\Tarea;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Costo real distinto de las horas (contrato de la 003 para la 007).
 *
 * @extends Factory<CostoReal>
 */
class CostoRealFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $tipo = fake()->randomElement(['material', 'servicio', 'licencia', 'viaje', 'otro']);

        return [
            'proyecto_id' => Proyecto::factory(),
            'fecha' => now()->subDays(fake()->numberBetween(1, 20))->startOfDay(),
            'concepto' => match ($tipo) {
                'material' => 'Material de oficina para los talleres',
                'servicio' => 'Hospedaje en la nube',
                'licencia' => 'Licencia anual de la herramienta de pruebas',
                'viaje' => 'Visita al campus regional',
                default => 'Gastos varios',
            },
            'tipo' => $tipo,
            'monto_centavos' => fake()->numberBetween(5, 150) * 1_000,
            'tarea_id' => fn (array $a) => Tarea::factory()->create(['proyecto_id' => $a['proyecto_id']])->id,
            'partida_id' => null,
        ];
    }
}
