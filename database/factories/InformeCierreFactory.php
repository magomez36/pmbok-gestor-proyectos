<?php

namespace Database\Factories;

use App\Models\InformeCierre;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Informe de cierre (contrato de la 003 para la 009). Por defecto, sin aprobar.
 *
 * @extends Factory<InformeCierre>
 */
class InformeCierreFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'resumen' => 'El proyecto entregó el alcance acordado dentro del presupuesto y con un retraso menor.',
            'comparacion' => [
                'alcance' => ['planificado' => '12 elementos', 'real' => '12 elementos', 'comentario' => 'Sin cambios de alcance pendientes.'],
                'cronograma' => ['fin_planificado' => now()->subDays(10)->toDateString(), 'fin_real' => now()->subDays(5)->toDateString(), 'comentario' => 'Cinco días de retraso.'],
                'costo' => ['bac_centavos' => 8_000_000, 'ac_centavos' => 7_900_000, 'comentario' => 'Dentro del presupuesto.'],
                'calidad' => ['criterios_cumplidos' => 4, 'criterios_totales' => 4, 'comentario' => 'Todos los criterios de calidad se cumplieron.'],
            ],
            'conclusiones' => 'Mantener las demostraciones quincenales y la automatización de pruebas.',
            'aprobado_en' => null,
            'aprobado_por' => null,
        ];
    }

    public function aprobado(): static
    {
        return $this->state(fn () => ['aprobado_en' => now()->subDays(2), 'aprobado_por' => ['id' => null, 'nombre' => 'Gerente del proyecto']]);
    }
}
