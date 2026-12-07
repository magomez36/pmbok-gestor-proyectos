<?php

namespace Database\Factories;

use App\Models\AsignacionRaci;
use App\Models\ElementoAlcance;
use App\Models\Enums\RolRaci;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Celda de la matriz RACI (contrato de la 003 para la 006): elemento y miembro del mismo proyecto.
 *
 * @extends Factory<AsignacionRaci>
 */
class AsignacionRaciFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'elemento_alcance_id' => fn (array $a) => ElementoAlcance::factory()->create(['proyecto_id' => $a['proyecto_id']])->id,
            'miembro_id' => fn (array $a) => MiembroEquipo::factory()->create(['proyecto_id' => $a['proyecto_id']])->id,
            'rol' => fake()->randomElement(RolRaci::cases()),
        ];
    }
}
