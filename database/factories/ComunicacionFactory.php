<?php

namespace Database\Factories;

use App\Models\Comunicacion;
use App\Models\Interesado;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Entrada del plan de comunicaciones (contrato de la 003 para la 006). La audiencia son interesados
 * del mismo proyecto.
 *
 * @extends Factory<Comunicacion>
 */
class ComunicacionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'informacion' => 'Informe de avance del proyecto',
            'interesado_ids' => fn (array $a) => [Interesado::factory()->create(['proyecto_id' => $a['proyecto_id']])->id],
            'metodo' => 'Reunión virtual',
            'frecuencia' => 'Quincenal',
            'formato' => 'Presentación y acta',
            'responsable_miembro_id' => null,
        ];
    }
}
