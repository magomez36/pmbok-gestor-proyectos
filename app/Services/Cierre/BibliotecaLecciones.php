<?php

namespace App\Services\Cierre;

use App\Models\Enums\EstadoProyecto;
use App\Models\LeccionAprendida;
use App\Models\Proyecto;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

/**
 * Biblioteca de lecciones aprendidas del portafolio (spec 009, historia 5; FR-015, FR-016; research D-01).
 *
 * Solo las lecciones consolidadas de proyectos cerrados. La lección se comparte con el portafolio entero, pero el
 * proyecto solo se identifica a quien puede consultarlo (principio II de la constitución).
 */
class BibliotecaLecciones
{
    public const POR_PAGINA = 10;

    /**
     * @param  array{q?: string|null, categoria?: string|null, tipo?: string|null, fase?: string|null, dominio?: string|null}  $filtros
     * @return LengthAwarePaginator<int, LeccionAprendida>
     */
    public function buscar(array $filtros): LengthAwarePaginator
    {
        $cerrados = array_map('strval', Proyecto::query()->where('estado', EstadoProyecto::Cerrado->value)->get(['_id'])->map(fn (Proyecto $p) => $p->id)->all());
        $consulta = LeccionAprendida::query()->whereIn('proyecto_id', $cerrados)->where('consolidada', true);

        if (filled($filtros['q'] ?? null)) {
            // Búsqueda en el índice de texto de las lecciones (spec 003); el driver de MongoDB acepta la condición como array.
            $consulta->whereRaw(['$text' => ['$search' => (string) $filtros['q']]]); // @phpstan-ignore argument.type
        }
        if (filled($filtros['tipo'] ?? null)) {
            $consulta->where('es_positiva', $filtros['tipo'] === 'funciono');
        }
        foreach (['categoria' => 'categoria', 'fase' => 'fase', 'dominio' => 'dominios'] as $filtro => $campo) {
            if (filled($filtros[$filtro] ?? null)) {
                $consulta->where($campo, (string) $filtros[$filtro]);
            }
        }

        return $consulta->orderBy('registrada_en', 'desc')->orderBy('titulo')->paginate(self::POR_PAGINA)->withQueryString();
    }

    /**
     * Proyecto de cada lección de la página: si la persona puede consultarlo (entonces se ve su código, nombre y
     * enlace) y el año de cierre.
     *
     * @param  LengthAwarePaginator<int, LeccionAprendida>  $lecciones
     * @return array<string, array{visible: bool, codigo: string, nombre: string, anio: int|null, proyecto: Proyecto}>
     */
    public function proyectos(LengthAwarePaginator $lecciones): array
    {
        $ids = collect($lecciones->items())->pluck('proyecto_id')->unique()->values()->all();

        return Proyecto::query()->findMany($ids)->mapWithKeys(fn (Proyecto $p) => [$p->id => [
            'visible' => Gate::allows('proyecto.ver', $p),
            'codigo' => $p->codigo,
            'nombre' => $p->nombre,
            'anio' => $p->cerrado_en === null ? null : (int) $p->cerrado_en->format('Y'),
            'proyecto' => $p,
        ]])->all();
    }
}
