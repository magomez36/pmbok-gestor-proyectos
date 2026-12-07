<?php

namespace Database\Factories;

use App\Models\Enums\PerspectivaCmi;
use App\Models\Enums\SentidoIndicador;
use App\Models\Enums\UnidadIndicador;
use App\Models\IndicadorKpi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IndicadorKpi>
 */
class IndicadorKpiFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'clave' => 'indicador_'.fake()->unique()->numberBetween(1, 99999),
            'nombre' => 'Indicador de prueba',
            'descripcion' => fake()->sentence(),
            'perspectiva' => PerspectivaCmi::Procesos,
            'unidad' => UnidadIndicador::Indice,
            'sentido' => SentidoIndicador::MayorEsMejor,
            'meta' => 1.0,
            'umbral_verde' => 0.95,
            'umbral_amarillo' => 0.85,
            'activo' => true,
            'orden' => 1,
        ];
    }
}
