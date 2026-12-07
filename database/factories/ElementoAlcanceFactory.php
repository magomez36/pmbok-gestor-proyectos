<?php

namespace Database\Factories;

use App\Models\ElementoAlcance;
use App\Models\Enums\TipoElementoAlcance;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Elemento de la EDT/WBS o del backlog (contrato de la 003 para la 006). Por defecto, un entregable raíz.
 *
 * @extends Factory<ElementoAlcance>
 */
class ElementoAlcanceFactory extends Factory
{
    private static int $siguiente = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $numero = ++self::$siguiente;

        return [
            'proyecto_id' => Proyecto::factory(),
            'tipo' => TipoElementoAlcance::Entregable,
            'codigo' => (string) $numero,
            'nombre' => fake()->randomElement(['Módulo de registro', 'Módulo de reportes', 'Integración con el ERP', 'Portal web', 'Aplicación móvil']),
            'descripcion' => null,
            'padre_id' => null,
            'nivel' => 1,
            'orden' => $numero,
            'estimacion_puntos' => null,
            'criterios_aceptacion' => ['Cumple los requisitos funcionales acordados.'],
        ];
    }

    public function hijoDe(ElementoAlcance $padre): static
    {
        return $this->state(fn () => [
            'proyecto_id' => $padre->proyecto_id,
            'tipo' => TipoElementoAlcance::PaqueteTrabajo,
            'codigo' => $padre->codigo.'.'.fake()->numberBetween(1, 9),
            'padre_id' => $padre->id,
            'nivel' => $padre->nivel + 1,
        ]);
    }

    public function historia(): static
    {
        return $this->state(fn () => [
            'tipo' => TipoElementoAlcance::Historia,
            'codigo' => 'HU-'.str_pad((string) fake()->numberBetween(1, 99), 2, '0', STR_PAD_LEFT),
            'nombre' => 'Como estudiante quiero '.fake()->randomElement(['consultar mis notas', 'reservar un laboratorio', 'pagar en línea']),
            'estimacion_puntos' => fake()->randomElement([1, 2, 3, 5, 8]),
        ]);
    }
}
