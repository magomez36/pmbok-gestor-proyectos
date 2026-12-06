<?php

namespace Database\Factories;

use App\Models\EntregableProyecto;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Estado de un entregable de fase en un proyecto (spec 003). Por defecto, pendiente.
 *
 * @extends Factory<EntregableProyecto>
 */
class EntregableProyectoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => fn () => Proyecto::factory()->create()->id,
            'clave' => 'inicio.registro_interesados',
            'fase' => Fase::Inicio,
            'completado' => false,
            'completado_en' => null,
            'completado_por' => null,
            'comentario' => null,
            'referencia' => null,
        ];
    }

    public function completado(): static
    {
        return $this->state(fn () => [
            'completado' => true,
            'completado_en' => now()->subDays(2),
            'completado_por' => ['id' => null, 'nombre' => 'Sistema'],
            'comentario' => 'Completado con los datos de prueba.',
        ]);
    }

    public function reabierto(): static
    {
        return $this->state(fn () => [
            'completado' => false,
            'reabierto_en' => now()->subDay(),
            'reabierto_por' => ['id' => null, 'nombre' => 'Sistema'],
            'motivo_reapertura' => 'La información dejó de cumplir el criterio.',
        ]);
    }
}
