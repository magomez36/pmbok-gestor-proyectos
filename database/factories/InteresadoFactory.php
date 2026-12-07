<?php

namespace Database\Factories;

use App\Models\Interesado;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Interesado (contrato de la 003 para la 004).
 *
 * @extends Factory<Interesado>
 */
class InteresadoFactory extends Factory
{
    /** Poder e interés (1-5) de cada cuadrante de la matriz de poder e interés. */
    private const CUADRANTES = [
        'gestionar_de_cerca' => [[4, 5], [4, 5], 'Reuniones quincenales y participación en las decisiones clave.'],
        'mantener_satisfecho' => [[4, 5], [1, 2], 'Informe mensual ejecutivo y consulta antes de cambios importantes.'],
        'mantener_informado' => [[1, 2], [4, 5], 'Boletín mensual y demostraciones de avance.'],
        'monitorear' => [[1, 2], [1, 2], 'Comunicaciones generales del proyecto.'],
    ];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'nombre' => fake()->name(),
            'cargo' => fake()->randomElement(['Director de TI', 'Coordinadora de admisiones', 'Jefe financiero', 'Docente investigador', 'Representante estudiantil']),
            'organizacion' => 'Universidad',
            'correo' => fake()->safeEmail(),
            'es_interno' => true,
            'poder' => fake()->numberBetween(1, 5),
            'interes' => fake()->numberBetween(1, 5),
            'estrategia' => 'Informar del avance en las reuniones de seguimiento.',
            'es_patrocinador' => false,
        ];
    }

    public function patrocinador(): static
    {
        return $this->cuadrante('gestionar_de_cerca')->state(fn () => ['es_patrocinador' => true, 'cargo' => 'Sponsor del proyecto']);
    }

    /** @param  'gestionar_de_cerca'|'mantener_satisfecho'|'mantener_informado'|'monitorear'  $cuadrante */
    public function cuadrante(string $cuadrante): static
    {
        [$poder, $interes, $estrategia] = self::CUADRANTES[$cuadrante];

        return $this->state(fn () => [
            'poder' => fake()->numberBetween(...$poder),
            'interes' => fake()->numberBetween(...$interes),
            'estrategia' => $estrategia,
        ]);
    }
}
