<?php

namespace Database\Factories;

use App\Models\Enums\OrigenMedicion;
use App\Models\MedicionKpi;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Medición de un indicador (contrato de la 003 para la 005, la 008 y la 010). Por defecto, un CPI
 * calculado con fecha de corte de hoy.
 *
 * @extends Factory<MedicionKpi>
 */
class MedicionKpiFactory extends Factory
{
    private static int $siguiente = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'indicador' => 'cpi',
            // Un día distinto por medición: el índice único es {proyecto, indicador, fecha de corte}.
            'fecha_corte' => now()->subDays(self::$siguiente++ % 3650)->startOfDay(),
            'valor' => fake()->randomFloat(2, 0.8, 1.1),
            'origen' => OrigenMedicion::Calculado,
            'registrada_por' => null,
            'nota' => null,
        ];
    }

    public function indicador(string $clave, float $valor): static
    {
        return $this->state(fn () => ['indicador' => $clave, 'valor' => $valor]);
    }

    public function manual(): static
    {
        return $this->state(fn () => [
            'indicador' => 'satisfaccion_sponsor',
            'valor' => (float) fake()->numberBetween(3, 5),
            'origen' => OrigenMedicion::Manual,
            'registrada_por' => ['id' => null, 'nombre' => 'Gerente del proyecto'],
        ]);
    }
}
