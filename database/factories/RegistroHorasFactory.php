<?php

namespace Database\Factories;

use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Tarea;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Horas trabajadas (contrato de la 003 para la 007): tarea y miembro del mismo proyecto, y costo =
 * horas × tarifa del miembro.
 *
 * @extends Factory<RegistroHoras>
 */
class RegistroHorasFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'tarea_id' => fn (array $a) => Tarea::factory()->create(['proyecto_id' => $a['proyecto_id']])->id,
            'miembro_id' => fn (array $a) => MiembroEquipo::factory()->create(['proyecto_id' => $a['proyecto_id']])->id,
            'fecha' => now()->subDays(fake()->numberBetween(1, 15))->startOfDay(),
            'horas' => (float) fake()->randomElement([1, 2, 3.5, 4, 6, 8]),
            'costo_centavos' => fn (array $a) => (int) round($a['horas'] * MiembroEquipo::query()->findOrFail($a['miembro_id'])->costo_hora_centavos),
            'descripcion' => 'Trabajo en la tarea asignada.',
        ];
    }
}
