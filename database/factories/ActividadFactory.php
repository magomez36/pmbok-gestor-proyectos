<?php

namespace Database\Factories;

use App\Models\Actividad;
use App\Models\ElementoAlcance;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Actividad del cronograma (contrato de la 003 para la 006). Por defecto, en curso alrededor de hoy.
 *
 * @extends Factory<Actividad>
 */
class ActividadFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $inicio = now()->subDays(fake()->numberBetween(5, 20))->startOfDay();

        return [
            'proyecto_id' => Proyecto::factory(),
            'elemento_alcance_id' => fn (array $a) => ElementoAlcance::factory()->create(['proyecto_id' => $a['proyecto_id']])->id,
            'nombre' => fake()->randomElement(['Levantamiento de requisitos', 'Diseño de la base de datos', 'Desarrollo del módulo', 'Pruebas de integración', 'Capacitación a usuarios']),
            'inicio_planificado' => $inicio,
            'fin_planificado' => $inicio->addDays(fake()->numberBetween(10, 40)),
            'es_hito' => false,
            'dependencias' => [],
            'valor_planificado_centavos' => fake()->numberBetween(5, 50) * 100_000,
            'porcentaje_avance' => fake()->numberBetween(0, 60),
            'inicio_real' => $inicio,
            'fin_real' => null,
            'hito_cumplido_en' => null,
            'responsable_miembro_id' => null,
            'orden' => fake()->numberBetween(1, 50),
        ];
    }

    public function hito(): static
    {
        return $this->state(fn (array $a) => ['es_hito' => true, 'nombre' => 'Hito: '.$a['nombre'], 'inicio_planificado' => $a['fin_planificado'], 'valor_planificado_centavos' => 0]);
    }

    public function pasada(int $diasAtras): static
    {
        return $this->state(function () use ($diasAtras) {
            $fin = now()->subDays($diasAtras)->startOfDay();

            return ['inicio_planificado' => $fin->subDays(20), 'fin_planificado' => $fin, 'inicio_real' => $fin->subDays(20), 'fin_real' => $fin, 'porcentaje_avance' => 100];
        });
    }

    public function futura(int $diasAdelante): static
    {
        return $this->state(function () use ($diasAdelante) {
            $inicio = now()->addDays($diasAdelante)->startOfDay();

            return ['inicio_planificado' => $inicio, 'fin_planificado' => $inicio->addDays(20), 'inicio_real' => null, 'fin_real' => null, 'porcentaje_avance' => 0];
        });
    }

    public function avance(int $porcentaje): static
    {
        return $this->state(fn () => ['porcentaje_avance' => $porcentaje]);
    }
}
