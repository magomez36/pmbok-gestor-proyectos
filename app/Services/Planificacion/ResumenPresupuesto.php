<?php

namespace App\Services\Planificacion;

use App\Models\ActaConstitucion;
use App\Models\Actividad;
use App\Models\Catalogo;
use App\Models\PartidaPresupuesto;
use App\Models\Proyecto;
use App\Support\Dinero;
use Illuminate\Database\Eloquent\Collection;

/**
 * Totales del presupuesto de un proyecto (spec 006, FR-017; data-model.md → "Cálculos"; research D-04): partidas por
 * categoría, BAC (sin la reserva), reserva, total, diferencia con el presupuesto preliminar del acta y diferencia entre
 * el valor planificado de las actividades y el BAC. Importes en centavos.
 */
final readonly class ResumenPresupuesto
{
    /**
     * @param  list<array{clave: string, nombre: string, partidas: Collection<int, PartidaPresupuesto>, subtotal: int}>  $categorias
     */
    public function __construct(
        public array $categorias,
        public int $bac,
        public int $reserva,
        public ?int $preliminar,
        public int $valorPlanificado,
        public int $partidas,
    ) {}

    public static function de(Proyecto $proyecto): self
    {
        $partidas = PartidaPresupuesto::query()->where('proyecto_id', $proyecto->id)->orderBy('categoria')->orderBy('descripcion')->get();
        $nombres = self::nombresDeCategorias();

        $categorias = $partidas->groupBy('categoria')->map(fn (Collection $grupo, string $clave) => [
            'clave' => $clave,
            'nombre' => $nombres[$clave] ?? $clave,
            'partidas' => $grupo->values(),
            'subtotal' => (int) $grupo->sum('monto_centavos'),
        ])->sortBy(fn (array $categoria) => array_search($categoria['clave'], array_keys($nombres), true))->values()->all();

        return new self(
            categorias: $categorias,
            bac: (int) $partidas->where('es_reserva', false)->sum('monto_centavos'),
            reserva: (int) $partidas->where('es_reserva', true)->sum('monto_centavos'),
            preliminar: ActaConstitucion::query()->where('proyecto_id', $proyecto->id)->first()?->presupuesto_preliminar_centavos,
            valorPlanificado: (int) Actividad::query()->where('proyecto_id', $proyecto->id)->sum('valor_planificado_centavos'),
            partidas: $partidas->count(),
        );
    }

    /** @return array<string, string> clave => nombre, en el orden del catálogo (también los inactivos) */
    public static function nombresDeCategorias(): array
    {
        $catalogo = Catalogo::query()->where('tipo', Catalogo::CATEGORIAS_PRESUPUESTO)->first();

        return collect($catalogo->valores ?? [])->mapWithKeys(fn (array $valor) => [$valor['clave'] => $valor['nombre']])->all();
    }

    public function total(): int
    {
        return $this->bac + $this->reserva;
    }

    /** Total frente al presupuesto preliminar del acta (positivo: por encima); null si no hay acta. */
    public function diferenciaPreliminar(): ?int
    {
        return $this->preliminar === null ? null : $this->total() - $this->preliminar;
    }

    /** Valor planificado de las actividades menos el BAC: 0 cuando coinciden (condición para aprobar). */
    public function diferenciaValorPlanificado(): int
    {
        return $this->valorPlanificado - $this->bac;
    }

    public function coincideValorPlanificado(): bool
    {
        return $this->diferenciaValorPlanificado() === 0;
    }

    /** Aviso cuando el valor planificado no coincide con el BAC, o null. */
    public function avisoValorPlanificado(): ?string
    {
        $diferencia = $this->diferenciaValorPlanificado();

        if ($diferencia === 0) {
            return null;
        }

        $detalle = $diferencia < 0 ? 'faltan '.Dinero::formatear(-$diferencia).' por repartir' : 'sobran '.Dinero::formatear($diferencia);

        return 'El valor planificado de las actividades ('.Dinero::formatear($this->valorPlanificado).') no coincide con el BAC del presupuesto ('.Dinero::formatear($this->bac)."): {$detalle}.";
    }
}
