<?php

namespace Database\Factories;

use App\Models\ActaConstitucion;
use App\Models\Enums\EstadoActa;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Acta de constitución (contrato de la 003 para la 004). Por defecto, en borrador.
 *
 * @extends Factory<ActaConstitucion>
 */
class ActaConstitucionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $inicio = now()->addDays(fake()->numberBetween(5, 30))->startOfDay();

        return [
            'proyecto_id' => Proyecto::factory(),
            'objetivo' => 'Digitalizar el proceso para reducir los tiempos de atención y los errores manuales.',
            'justificacion' => 'El proceso actual depende de hojas de cálculo y correos, con retrasos y pérdida de información.',
            'alcance_alto_nivel' => 'Análisis, desarrollo, pruebas y puesta en producción del sistema, con la capacitación de los usuarios.',
            'presupuesto_preliminar_centavos' => fake()->numberBetween(50, 300) * 100_000,
            'fecha_inicio_preliminar' => $inicio,
            'fecha_fin_preliminar' => $inicio->addMonths(fake()->numberBetween(4, 10)),
            'patrocinador' => ['nombre' => 'Rosa Vega', 'cargo' => 'Vicerrectora académica', 'correo' => 'rosa.vega@universidad.edu.ec'],
            'supuestos' => ['El equipo de TI dedica dos personas a tiempo completo.', 'Los usuarios clave participan en las pruebas.'],
            'restricciones' => ['La puesta en producción debe hacerse fuera del periodo de matrículas.'],
            'estado' => EstadoActa::Borrador,
            'aprobacion' => null,
        ];
    }

    public function aprobada(): static
    {
        return $this->state(fn (array $atributos) => [
            'estado' => EstadoActa::Aprobada,
            'aprobacion' => [
                'aprobada_por' => $atributos['patrocinador']['nombre'] ?? 'Rosa Vega',
                'aprobada_en' => now()->subDays(3)->utc()->toIso8601ZuluString(),
                'comentario' => 'Aprobada en el comité de dirección.',
                'registrada_por' => ['id' => null, 'nombre' => 'Gerente del proyecto'],
            ],
        ]);
    }
}
