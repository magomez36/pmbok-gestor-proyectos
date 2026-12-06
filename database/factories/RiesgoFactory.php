<?php

namespace Database\Factories;

use App\Models\Enums\EstadoRiesgo;
use App\Models\Enums\EstrategiaRiesgo;
use App\Models\Proyecto;
use App\Models\Riesgo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Riesgo (contrato de la 003 para la 006 y la 008). La severidad es probabilidad × impacto, como la
 * calcula la 006.
 *
 * @extends Factory<Riesgo>
 */
class RiesgoFactory extends Factory
{
    private static int $siguiente = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $probabilidad = fake()->numberBetween(1, 5);
        $impacto = fake()->numberBetween(1, 5);

        return [
            'proyecto_id' => Proyecto::factory(),
            'codigo' => sprintf('R-%02d', ++self::$siguiente),
            'descripcion' => fake()->randomElement([
                'Retraso en la entrega de los datos del sistema anterior.',
                'Rotación de un desarrollador clave.',
                'Cambios en la normativa durante el proyecto.',
                'Baja participación de los usuarios en las pruebas.',
            ]),
            'tipo' => fake()->randomElement(['tecnico', 'externo', 'organizacional', 'gestion']),
            'probabilidad' => $probabilidad,
            'impacto' => $impacto,
            'severidad' => $probabilidad * $impacto,
            'estrategia' => EstrategiaRiesgo::Mitigar,
            'plan_respuesta' => 'Definir un plan de contingencia y revisarlo en cada reunión de seguimiento.',
            'responsable_miembro_id' => null,
            'disparadores' => ['El hito asociado se retrasa más de una semana.'],
            'estado' => EstadoRiesgo::Identificado,
            'seguimientos' => [],
        ];
    }

    public function alto(): static
    {
        return $this->state(fn () => ['probabilidad' => 4, 'impacto' => 5, 'severidad' => 20, 'estado' => EstadoRiesgo::EnSeguimiento]);
    }

    public function materializado(): static
    {
        return $this->state(fn () => ['estado' => EstadoRiesgo::Materializado, 'seguimientos' => [[
            'fecha' => now()->subDays(2)->toDateString(),
            'estado' => EstadoRiesgo::Materializado->value,
            'nota' => 'El riesgo se materializó; se activa el plan de contingencia.',
            'registrado_por' => ['id' => null, 'nombre' => 'Gerente del proyecto'],
        ]]]);
    }

    public function cerrado(): static
    {
        return $this->state(fn () => ['estado' => EstadoRiesgo::Cerrado]);
    }
}
