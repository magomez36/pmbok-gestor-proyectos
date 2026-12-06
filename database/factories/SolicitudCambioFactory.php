<?php

namespace Database\Factories;

use App\Models\Enums\EstadoSolicitudCambio;
use App\Models\Enums\TipoLineaBase;
use App\Models\Proyecto;
use App\Models\SolicitudCambio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solicitud de cambio (contrato de la 003 para la 008). Por defecto, registrada y sin decidir.
 *
 * @extends Factory<SolicitudCambio>
 */
class SolicitudCambioFactory extends Factory
{
    private static int $siguiente = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'codigo' => sprintf('SC-%02d', ++self::$siguiente),
            'titulo' => fake()->randomElement(['Añadir pago con tarjeta', 'Ampliar el plazo de pruebas', 'Integrar con el sistema de becas']),
            'descripcion' => 'El área usuaria solicita ampliar el alcance acordado.',
            'justificacion' => 'Nueva normativa institucional que entra en vigor este semestre.',
            'lineas_afectadas' => [TipoLineaBase::Alcance, TipoLineaBase::Cronograma],
            'impacto' => [
                'alcance' => 'Un módulo adicional.',
                'cronograma_dias' => 15,
                'costo_centavos' => 1_200_000,
                'riesgos' => 'Aumenta la carga del equipo de desarrollo.',
                'calidad' => 'Sin impacto si se mantienen las pruebas.',
            ],
            'estado' => EstadoSolicitudCambio::Registrada,
            'solicitada_por' => ['id' => null, 'nombre' => 'Gerente del proyecto'],
            'solicitada_en' => now()->subDays(7),
            'decision' => null,
            'lineas_base_generadas' => [],
        ];
    }

    public function enAnalisis(): static
    {
        return $this->state(fn () => ['estado' => EstadoSolicitudCambio::EnAnalisis, 'decision' => null]);
    }

    public function aprobada(): static
    {
        return $this->decidida(EstadoSolicitudCambio::Aprobada, 'Aprobada por el comité de control de cambios.');
    }

    public function rechazada(): static
    {
        return $this->decidida(EstadoSolicitudCambio::Rechazada, 'Rechazada: no cabe en el presupuesto disponible.');
    }

    private function decidida(EstadoSolicitudCambio $estado, string $comentario): static
    {
        return $this->state(fn () => ['estado' => $estado, 'decision' => [
            'por' => ['id' => null, 'nombre' => 'Gerente del proyecto'],
            'en' => now()->subDays(2)->utc()->toIso8601ZuluString(),
            'comentario' => $comentario,
        ]]);
    }
}
