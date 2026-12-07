<?php

namespace Database\Factories;

use App\Models\Enums\TipoLineaBase;
use App\Models\LineaBase;
use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Versión de una línea base (contrato de la 003 para la 006, la 008 y la 009). Por defecto, la versión
 * 1 vigente de la línea base de costo, con una instantánea ficticia pero con la forma correcta.
 *
 * @extends Factory<LineaBase>
 */
class LineaBaseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proyecto_id' => Proyecto::factory(),
            'tipo' => TipoLineaBase::Costo,
            'version' => 1,
            'vigente' => true,
            'aprobada_en' => now()->subDays(20),
            'aprobada_por' => ['id' => null, 'nombre' => 'Gerente del proyecto'],
            'solicitud_cambio_id' => null,
            'motivo' => null,
            'contenido' => self::contenido(TipoLineaBase::Costo),
        ];
    }

    public function alcance(): static
    {
        return $this->state(fn () => ['tipo' => TipoLineaBase::Alcance, 'contenido' => self::contenido(TipoLineaBase::Alcance)]);
    }

    public function cronograma(): static
    {
        return $this->state(fn () => ['tipo' => TipoLineaBase::Cronograma, 'contenido' => self::contenido(TipoLineaBase::Cronograma)]);
    }

    public function costo(): static
    {
        return $this->state(fn () => ['tipo' => TipoLineaBase::Costo, 'contenido' => self::contenido(TipoLineaBase::Costo)]);
    }

    public function version(int $version): static
    {
        return $this->state(fn () => ['version' => $version, 'motivo' => $version > 1 ? 'Cambio aprobado' : null]);
    }

    public function noVigente(): static
    {
        return $this->state(fn () => ['vigente' => false]);
    }

    /**
     * Instantánea de ejemplo con la forma de data-model.md → lineas_base.contenido.
     *
     * @return array<string, mixed>
     */
    public static function contenido(TipoLineaBase $tipo): array
    {
        $id = fn () => Str::lower((string) Str::ulid());

        return match ($tipo) {
            TipoLineaBase::Alcance => ['elementos' => [
                ['id' => $id(), 'codigo' => '1', 'nombre' => 'Portal web', 'tipo' => 'entregable'],
                ['id' => $id(), 'codigo' => '1.1', 'nombre' => 'Registro de usuarios', 'tipo' => 'paquete_trabajo'],
            ]],
            TipoLineaBase::Cronograma => ['actividades' => [
                ['id' => $id(), 'nombre' => 'Análisis', 'inicio' => now()->subDays(60)->toDateString(), 'fin' => now()->subDays(40)->toDateString(), 'es_hito' => false, 'valor_planificado_centavos' => 2_000_000],
                ['id' => $id(), 'nombre' => 'Desarrollo', 'inicio' => now()->subDays(39)->toDateString(), 'fin' => now()->addDays(20)->toDateString(), 'es_hito' => false, 'valor_planificado_centavos' => 6_000_000],
            ]],
            TipoLineaBase::Costo => ['partidas' => [
                ['id' => $id(), 'categoria' => 'personal', 'descripcion' => 'Equipo de desarrollo', 'monto_centavos' => 6_000_000, 'es_reserva' => false],
                ['id' => $id(), 'categoria' => 'software', 'descripcion' => 'Licencias', 'monto_centavos' => 2_000_000, 'es_reserva' => false],
                ['id' => $id(), 'categoria' => 'contingencia', 'descripcion' => 'Reserva de contingencia', 'monto_centavos' => 800_000, 'es_reserva' => true],
            ], 'total_centavos' => 8_000_000],
        };
    }
}
