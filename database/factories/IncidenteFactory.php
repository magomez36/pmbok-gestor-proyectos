<?php

namespace Database\Factories;

use App\Models\Enums\EstadoIncidente;
use App\Models\Enums\PrioridadIncidente;
use App\Models\Incidente;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Incidente (contrato de la 003 para la 007). Por defecto, interno y abierto.
 *
 * @extends Factory<Incidente>
 */
class IncidenteFactory extends Factory
{
    private static int $siguiente = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'codigo' => sprintf('INC-%02d', ++self::$siguiente),
            'titulo' => fake()->randomElement(['Error al guardar el formulario', 'Lentitud en el reporte mensual', 'Fallo en la integración con el correo']),
            'descripcion' => 'Se reproduce en el entorno de pruebas con datos reales.',
            'prioridad' => fake()->randomElement(PrioridadIncidente::cases()),
            'estado' => EstadoIncidente::Abierto,
            'responsable_miembro_id' => null,
            'tarea_id' => null,
            'reportado_por_cliente' => false,
            'reportado_en' => now()->subDays(fake()->numberBetween(1, 10)),
            'resuelto_en' => null,
            'resolucion' => null,
        ];
    }

    public function delCliente(): static
    {
        return $this->state(fn () => ['reportado_por_cliente' => true]);
    }

    public function resuelto(): static
    {
        return $this->state(fn () => ['estado' => EstadoIncidente::Resuelto, 'resuelto_en' => now()->subHours(6), 'resolucion' => 'Se corrigió la validación y se desplegó la corrección.']);
    }
}
