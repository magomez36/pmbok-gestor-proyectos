<?php

namespace Database\Factories;

use App\Models\EntregableProducto;
use App\Models\Enums\EstadoEntregableProducto;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Entregable al cliente (contrato de la 003 para la 007 y la 009). Por defecto, en trabajo.
 *
 * @extends Factory<EntregableProducto>
 */
class EntregableProductoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'elemento_alcance_id' => null,
            'nombre' => fake()->randomElement(['Módulo de registro en producción', 'Manual de usuario', 'Informe de pruebas de aceptación']),
            'descripcion' => null,
            'estado' => EstadoEntregableProducto::EnTrabajo,
            'presentaciones' => [],
            'aceptado_en' => null,
        ];
    }

    public function presentado(): static
    {
        return $this->state(fn () => ['estado' => EstadoEntregableProducto::Presentado, 'presentaciones' => [self::presentacion(null)]]);
    }

    public function aceptado(): static
    {
        return $this->state(fn () => ['estado' => EstadoEntregableProducto::Aceptado, 'presentaciones' => [self::presentacion('aceptado')], 'aceptado_en' => now()->subDay()]);
    }

    public function rechazado(string $motivo): static
    {
        return $this->state(fn () => ['estado' => EstadoEntregableProducto::Rechazado, 'presentaciones' => [self::presentacion('rechazado', $motivo)]]);
    }

    /**
     * @return array<string, string|null>
     */
    private static function presentacion(?string $resultado, ?string $motivo = null): array
    {
        return [
            'presentado_en' => now()->subDays(3)->utc()->toIso8601ZuluString(),
            'resultado' => $resultado,
            'decidido_en' => $resultado === null ? null : now()->subDay()->utc()->toIso8601ZuluString(),
            'decidido_por' => $resultado === null ? null : 'Rosa Vega',
            'motivo' => $motivo,
        ];
    }
}
