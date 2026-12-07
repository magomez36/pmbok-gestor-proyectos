<?php

namespace Database\Factories;

use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\Enums\TipoTransicion;
use App\Models\Proyecto;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Proyectos de prueba (spec 003, contracts/modelos-y-datos-de-prueba.md). Por defecto: en Inicio, en
 * curso y con un gerente nuevo. `enFase()` construye un historial coherente: un avance por cada fase
 * anterior, con su aprobación registrada.
 *
 * @extends Factory<Proyecto>
 */
class ProyectoFactory extends Factory
{
    /** @var list<string> */
    private const SISTEMAS = [
        'Portal de admisiones', 'Sistema de matrículas', 'App de bienestar estudiantil', 'Plataforma de tutorías',
        'Sistema de gestión documental', 'Mesa de ayuda', 'Repositorio institucional', 'Sistema de inventario',
        'Intranet de docentes', 'Plataforma de pagos en línea', 'Sistema de reservas de espacios', 'Portal de empleo',
    ];

    /** @var list<string> */
    private const AREAS = ['académica', 'financiera', 'de posgrado', 'de vinculación', 'de investigación', 'administrativa'];

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'codigo' => fake()->unique()->numerify('PRY-####'),
            'nombre' => fake()->randomElement(self::SISTEMAS).' '.fake()->randomElement(self::AREAS),
            'descripcion' => fake()->paragraph(),
            'gerente_id' => fn () => (string) User::factory()->gerente()->create()->getKey(),
            'estado' => EstadoProyecto::EnCurso,
            'fase' => Fase::Inicio,
            'fase_iniciada_en' => now()->subDays(fake()->numberBetween(1, 30)),
            'transiciones' => [],
            'cerrado_en' => null,
        ];
    }

    public function paraGerente(User $gerente): static
    {
        return $this->state(fn () => ['gerente_id' => (string) $gerente->getKey()]);
    }

    /** En la fase dada, con un avance registrado por cada fase anterior (30 días por fase). */
    public function enFase(Fase $fase): static
    {
        return $this->state(function () use ($fase) {
            $transiciones = [];
            $inicio = now()->subDays(30 * ($fase->numero() - 1) + 10);

            foreach (Fase::enOrden() as $indice => $desde) {
                if ($desde === $fase) {
                    break;
                }

                $transiciones[] = self::transicion(TipoTransicion::Avance, $desde, $desde->siguiente(), $inicio->addDays(30 * ($indice + 1)));
            }

            return ['fase' => $fase, 'transiciones' => $transiciones, 'fase_iniciada_en' => now()->subDays(10)];
        });
    }

    public function enPausa(): static
    {
        return $this->state(fn () => ['estado' => EstadoProyecto::EnPausa]);
    }

    /** Cerrado tras registrar el paso de la fase de Cierre. */
    public function cerrado(): static
    {
        return $this->enFase(Fase::Cierre)->state(fn (array $atributos) => [
            'estado' => EstadoProyecto::Cerrado,
            'cerrado_en' => now()->subDay(),
            'transiciones' => [...$atributos['transiciones'], self::transicion(TipoTransicion::Cierre, Fase::Cierre, null, now()->subDay())],
        ]);
    }

    /**
     * Transición de avance o cierre con una aprobación verosímil (data-model.md → proyectos.transiciones).
     *
     * @return array<string, mixed>
     */
    public static function transicion(TipoTransicion $tipo, Fase $desde, ?Fase $hacia, DateTimeInterface $momento): array
    {
        $registrada = CarbonImmutable::instance($momento)->utc();

        return [
            'id' => (string) Str::ulid(),
            'tipo' => $tipo->value,
            'desde' => $desde->value,
            'hacia' => $hacia?->value,
            'aprobacion' => $tipo === TipoTransicion::Retroceso ? null : [
                'fecha' => $registrada->subDay()->toDateString(),
                'nombre' => 'Rosa Vega',
                'rol' => 'Sponsor',
            ],
            'comentario' => $tipo === TipoTransicion::Retroceso
                ? 'Cambio de alcance que obliga a replanificar.'
                : "Entregables de {$desde->etiqueta()} revisados y aprobados en comité.",
            'registrada_por' => ['id' => null, 'nombre' => 'Gerente del proyecto'],
            'registrada_en' => $registrada->toIso8601ZuluString(),
            'entregables_completos' => [],
        ];
    }
}
