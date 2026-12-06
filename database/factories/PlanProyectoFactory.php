<?php

namespace Database\Factories;

use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Plan del proyecto (contrato de la 003 para la 006). Por defecto, predictivo y sin aprobar.
 *
 * @extends Factory<PlanProyecto>
 */
class PlanProyectoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'enfoque' => EnfoqueDesarrollo::Predictivo,
            'justificacion_enfoque' => 'Los requisitos están definidos por la normativa y cambian poco.',
            'criterios_calidad' => [
                ['descripcion' => 'Disponibilidad del sistema', 'metrica' => 'Tiempo en línea mensual', 'objetivo' => '≥ 99 %'],
                ['descripcion' => 'Defectos en producción', 'metrica' => 'Defectos críticos por versión', 'objetivo' => '0'],
            ],
            'criterios_aceptacion' => [
                ['descripcion' => 'Las pruebas de aceptación de usuario se superan sin defectos críticos.'],
                ['descripcion' => 'El sponsor firma el acta de aceptación de cada entregable.'],
            ],
            'aprobado_en' => null,
            'aprobado_por' => null,
        ];
    }

    public function enfoque(EnfoqueDesarrollo $enfoque): static
    {
        return $this->state(fn () => ['enfoque' => $enfoque]);
    }

    public function aprobado(): static
    {
        return $this->state(fn () => ['aprobado_en' => now()->subDays(5), 'aprobado_por' => ['id' => null, 'nombre' => 'Gerente del proyecto']]);
    }
}
