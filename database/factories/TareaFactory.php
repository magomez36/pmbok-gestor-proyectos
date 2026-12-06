<?php

namespace Database\Factories;

use App\Models\Actividad;
use App\Models\Enums\EstadoTarea;
use App\Models\Proyecto;
use App\Models\Tarea;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Tarea del tablero (contrato de la 003 para la 007): su actividad y su elemento son del mismo proyecto.
 *
 * @extends Factory<Tarea>
 */
class TareaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'actividad_id' => fn (array $a) => Actividad::factory()->create(['proyecto_id' => $a['proyecto_id']])->id,
            'elemento_alcance_id' => fn (array $a) => Actividad::query()->findOrFail($a['actividad_id'])->elemento_alcance_id,
            'responsable_miembro_id' => null,
            'titulo' => fake()->randomElement(['Crear el formulario de registro', 'Validar los datos de entrada', 'Escribir las pruebas', 'Revisar el diseño con el usuario']),
            'descripcion' => null,
            'estado' => EstadoTarea::EnProgreso,
            'porcentaje_avance' => fake()->numberBetween(10, 90),
            'orden' => fake()->numberBetween(1, 100),
            'inicio_planificado' => now()->subDays(5)->startOfDay(),
            'fin_planificado' => now()->addDays(5)->startOfDay(),
            'inicio_real' => now()->subDays(4)->startOfDay(),
            'fin_real' => null,
        ];
    }

    public function estado(EstadoTarea $estado): static
    {
        return $this->state(fn () => [
            'estado' => $estado,
            'porcentaje_avance' => match ($estado) {
                EstadoTarea::PorHacer => 0,
                EstadoTarea::Hecha => 100,
                default => fake()->numberBetween(10, 90),
            },
            'inicio_real' => $estado === EstadoTarea::PorHacer ? null : now()->subDays(4)->startOfDay(),
            'fin_real' => $estado === EstadoTarea::Hecha ? now()->subDay()->startOfDay() : null,
        ]);
    }
}
