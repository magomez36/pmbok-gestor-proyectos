<?php

namespace Database\Factories;

use App\Models\DefinicionEntregable;
use App\Models\Enums\DominioDesempeno;
use App\Models\Enums\Fase;
use App\Models\Enums\ModoCumplimiento;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Entregables de fase de prueba (spec 003). Por defecto: manual, obligatorio y activo, en Inicio.
 *
 * @extends Factory<DefinicionEntregable>
 */
class DefinicionEntregableFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'clave' => 'personalizado.'.Str::lower((string) Str::ulid()),
            'fase' => Fase::Inicio,
            'nombre' => fake()->randomElement(['Reunión de arranque', 'Revisión con el comité', 'Informe de avance', 'Presentación a usuarios']),
            'descripcion' => fake()->sentence(),
            'dominios' => [DominioDesempeno::Planificacion],
            'obligatorio' => true,
            'activo' => true,
            'modo' => ModoCumplimiento::Manual,
            'spec' => null,
            'orden' => 100,
        ];
    }

    public function manual(): static
    {
        return $this->state(fn () => ['modo' => ModoCumplimiento::Manual, 'spec' => null]);
    }

    public function automatico(string $spec): static
    {
        return $this->state(fn () => ['modo' => ModoCumplimiento::Automatico, 'spec' => $spec]);
    }

    public function opcional(): static
    {
        return $this->state(fn () => ['obligatorio' => false]);
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['activo' => false]);
    }

    public function deFase(Fase $fase): static
    {
        return $this->state(fn () => ['fase' => $fase]);
    }
}
