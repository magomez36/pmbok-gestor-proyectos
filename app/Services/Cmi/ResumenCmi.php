<?php

namespace App\Services\Cmi;

use App\Models\Enums\Fase;

/**
 * Resumen de los proyectos que ve una persona (spec 005, data-model.md → ResumenCmi; research D-06).
 * La salud, la fase y el gerente cuentan solo los proyectos abiertos; los cerrados se cuentan aparte.
 * La spec 010 añade el ranking de salud y el presupuesto frente al ejecutado (FR-005, FR-006; D-04, D-05).
 */
final readonly class ResumenCmi
{
    public int $abiertos;

    public int $cerrados;

    /** @var array<string, int> proyectos abiertos por color */
    public array $porSalud;

    /** @var array<string, int> proyectos abiertos por fase, en el orden del ciclo de vida */
    public array $porFase;

    /** @var list<array{nombre: string, total: int, verde: int, amarillo: int, rojo: int}> por nombre */
    public array $porGerente;

    /** @var list<FichaCmi> de peor a mejor salud y después por nombre */
    public array $conAlertas;

    /** @var list<FichaCmi> los abiertos de peor a mejor salud y, al final, los cerrados */
    public array $ranking;

    /** Suma del presupuesto (BAC) de todos los proyectos, en centavos. */
    public int $presupuesto;

    /** Suma del costo real (AC) de todos los proyectos, en centavos. */
    public int $ejecutado;

    /** @var array<string, int> puesto en el ranking de cada proyecto abierto, por id */
    private array $puestos;

    /**
     * @param  list<FichaCmi>  $fichas  todos los proyectos visibles, ordenados por nombre
     */
    public function __construct(public array $fichas)
    {
        $abiertas = array_values(array_filter($fichas, fn (FichaCmi $f) => ! $f->proyecto->estaCerrado()));

        $this->abiertos = count($abiertas);
        $this->cerrados = count($fichas) - count($abiertas);
        $this->porSalud = self::contarPorSalud($abiertas);
        $this->porFase = self::contarPorFase($abiertas);
        $this->porGerente = self::contarPorGerente($abiertas);

        // La ordenación de PHP es estable: con la misma salud se mantiene el orden por nombre.
        $conAlertas = array_values(array_filter($abiertas, fn (FichaCmi $f) => $f->alertas !== []));
        usort($conAlertas, fn (FichaCmi $a, FichaCmi $b) => $b->salud->semaforo->gravedad() <=> $a->salud->semaforo->gravedad());
        $this->conAlertas = $conAlertas;

        $ordenadas = $abiertas;
        usort($ordenadas, fn (FichaCmi $a, FichaCmi $b) => self::orden($a) <=> self::orden($b));
        $this->ranking = [...$ordenadas, ...array_values(array_filter($fichas, fn (FichaCmi $f) => $f->proyecto->estaCerrado()))];
        $this->puestos = array_flip(array_map(fn (FichaCmi $f) => $f->proyecto->id, $ordenadas));

        $this->presupuesto = array_sum(array_map(fn (FichaCmi $f) => $f->desempeno->kpis->valorGanado->bac ?? 0, $fichas));
        $this->ejecutado = array_sum(array_map(fn (FichaCmi $f) => $f->desempeno->kpis->valorGanado->ac ?? 0, $fichas));
    }

    /** Puesto en el ranking, desde 1 (la peor salud); null si el proyecto está cerrado. */
    public function puesto(FichaCmi $ficha): ?int
    {
        $indice = $this->puestos[$ficha->proyecto->id] ?? null;

        return $indice === null ? null : $indice + 1;
    }

    /** Parte del presupuesto ya ejecutada; null si no hay presupuesto. */
    public function porcentajeEjecutado(): ?float
    {
        return $this->presupuesto > 0 ? round($this->ejecutado / $this->presupuesto * 100, 2) : null;
    }

    /**
     * Rojo, amarillo, verde y sin datos; con la misma salud, primero el índice más bajo.
     *
     * @return array{int, float}
     */
    private static function orden(FichaCmi $ficha): array
    {
        return [$ficha->salud->medida ? -$ficha->salud->semaforo->gravedad() : 1, $ficha->desempeno->indiceMasBajo() ?? 0.0];
    }

    /**
     * @param  list<FichaCmi>  $fichas
     * @return array{verde: int, amarillo: int, rojo: int}
     */
    private static function contarPorSalud(array $fichas): array
    {
        $cuantas = fn (Semaforo $color) => count(array_filter($fichas, fn (FichaCmi $f) => $f->salud->semaforo === $color));

        return ['verde' => $cuantas(Semaforo::Verde), 'amarillo' => $cuantas(Semaforo::Amarillo), 'rojo' => $cuantas(Semaforo::Rojo)];
    }

    /**
     * @param  list<FichaCmi>  $fichas
     * @return array<string, int>
     */
    private static function contarPorFase(array $fichas): array
    {
        $conteo = [];
        foreach (Fase::enOrden() as $fase) {
            $conteo[$fase->value] = count(array_filter($fichas, fn (FichaCmi $f) => $f->proyecto->fase === $fase));
        }

        return $conteo;
    }

    /**
     * Agrupa por cuenta, no por nombre: dos gerentes pueden llamarse igual.
     *
     * @param  list<FichaCmi>  $fichas
     * @return list<array{nombre: string, total: int, verde: int, amarillo: int, rojo: int}>
     */
    private static function contarPorGerente(array $fichas): array
    {
        return collect($fichas)
            ->groupBy(fn (FichaCmi $f) => (string) $f->proyecto->gerente?->getKey())
            ->map(fn ($grupo) => [
                'nombre' => $grupo->first()->proyecto->gerente->name ?? 'Sin gerente',
                'total' => $grupo->count(),
                ...self::contarPorSalud(array_values($grupo->all())),
            ])
            ->sortBy('nombre', SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
    }
}
