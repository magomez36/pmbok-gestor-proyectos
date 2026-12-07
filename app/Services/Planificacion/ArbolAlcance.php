<?php

namespace App\Services\Planificacion;

use App\Models\ElementoAlcance;
use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\Enums\TipoElementoAlcance;
use Illuminate\Support\Collection;

/**
 * Reglas del árbol del alcance (EDT/WBS o backlog), sin base de datos: trabajan sobre los elementos del proyecto ya
 * leídos, que son decenas (spec 006, FR-008, FR-009; research D-12).
 */
final class ArbolAlcance
{
    public const NIVEL_MAXIMO = 4;

    public const MENSAJE_PADRE_AJENO = 'Elige un elemento del alcance de este proyecto.';

    public const MENSAJE_NIVELES = 'El alcance tiene como máximo 4 niveles: elige un padre de un nivel superior.';

    public const MENSAJE_CICLO = 'Un elemento no puede ir dentro de sí mismo ni de uno de sus elementos: elige otro padre.';

    /** @return list<TipoElementoAlcance> */
    public static function tiposPermitidos(EnfoqueDesarrollo $enfoque): array
    {
        return match ($enfoque) {
            EnfoqueDesarrollo::Predictivo => [TipoElementoAlcance::Entregable, TipoElementoAlcance::PaqueteTrabajo],
            EnfoqueDesarrollo::Agil => [TipoElementoAlcance::Epica, TipoElementoAlcance::Historia],
            EnfoqueDesarrollo::Hibrido => TipoElementoAlcance::cases(),
        };
    }

    /** Los paquetes de trabajo y las historias son hojas. */
    public static function admiteHijos(TipoElementoAlcance $tipo): bool
    {
        return ! in_array($tipo, [TipoElementoAlcance::PaqueteTrabajo, TipoElementoAlcance::Historia], true);
    }

    /**
     * Motivo por el que `$padreId` no puede ser el padre del elemento `$elementoId` (null si es nuevo), o null.
     *
     * @param  Collection<int, ElementoAlcance>  $todos  los elementos del proyecto
     */
    public static function errorDePadre(?string $padreId, ?string $elementoId, Collection $todos): ?string
    {
        if ($padreId === null) {
            return null;
        }

        $padre = $todos->firstWhere('id', $padreId);

        if (! $padre instanceof ElementoAlcance) {
            return self::MENSAJE_PADRE_AJENO;
        }

        if ($elementoId !== null && ($padreId === $elementoId || in_array($padreId, array_map(fn (ElementoAlcance $e) => $e->id, self::descendientes($elementoId, $todos)), true))) {
            return self::MENSAJE_CICLO;
        }

        if (! self::admiteHijos($padre->tipo)) {
            return "«{$padre->codigo} {$padre->nombre}» es ".self::articulo($padre->tipo).' '.mb_strtolower($padre->tipo->etiqueta()).' y no admite elementos dentro: elige otro padre.';
        }

        $profundidad = $elementoId === null ? 1 : self::profundidad($elementoId, $todos);

        return $padre->nivel + $profundidad > self::NIVEL_MAXIMO ? self::MENSAJE_NIVELES : null;
    }

    /**
     * Todos los elementos que cuelgan de `$id`, en el orden del árbol.
     *
     * @param  Collection<int, ElementoAlcance>  $todos
     * @return list<ElementoAlcance>
     */
    public static function descendientes(string $id, Collection $todos): array
    {
        $resultado = [];

        foreach (self::hijos($id, $todos) as $hijo) {
            $resultado = [...$resultado, $hijo, ...self::descendientes($hijo->id, $todos)];
        }

        return $resultado;
    }

    /**
     * Niveles del subárbol de `$id`, contando el propio elemento (una hoja tiene 1).
     *
     * @param  Collection<int, ElementoAlcance>  $todos
     */
    public static function profundidad(string $id, Collection $todos): int
    {
        $hijos = self::hijos($id, $todos);

        return 1 + ($hijos === [] ? 0 : max(array_map(fn (ElementoAlcance $hijo) => self::profundidad($hijo->id, $todos), $hijos)));
    }

    /**
     * El árbol ordenado (orden y después código), con la suma de puntos de las historias de cada nodo (null si no hay).
     *
     * @param  Collection<int, ElementoAlcance>  $todos
     * @return list<array{elemento: ElementoAlcance, hijos: list<mixed>, puntos: int|null}>
     */
    public static function arbol(Collection $todos, ?string $padreId = null): array
    {
        return array_map(function (ElementoAlcance $elemento) use ($todos) {
            $hijos = self::arbol($todos, $elemento->id);
            $puntosHijos = array_filter(array_map(fn (array $hijo) => $hijo['puntos'], $hijos), fn (?int $puntos) => $puntos !== null);
            $propios = $elemento->tipo === TipoElementoAlcance::Historia ? $elemento->estimacion_puntos : null;

            return [
                'elemento' => $elemento,
                'hijos' => $hijos,
                'puntos' => $propios ?? ($puntosHijos === [] ? null : array_sum($puntosHijos)),
            ];
        }, self::hijos($padreId, $todos));
    }

    /**
     * Los elementos en el orden en que se recorre el árbol (para listas desplegables y la línea base de alcance).
     *
     * @param  Collection<int, ElementoAlcance>  $todos
     * @return list<ElementoAlcance>
     */
    public static function enOrden(Collection $todos): array
    {
        $resultado = [];

        foreach (self::hijos(null, $todos) as $raiz) {
            $resultado = [...$resultado, $raiz, ...self::descendientes($raiz->id, $todos)];
        }

        return $resultado;
    }

    /**
     * @param  Collection<int, ElementoAlcance>  $todos
     * @return list<ElementoAlcance>
     */
    private static function hijos(?string $padreId, Collection $todos): array
    {
        return $todos->filter(fn (ElementoAlcance $elemento) => $elemento->padre_id === $padreId)
            ->sortBy([['orden', 'asc'], fn (ElementoAlcance $a, ElementoAlcance $b) => strnatcmp($a->codigo, $b->codigo)])
            ->values()->all();
    }

    private static function articulo(TipoElementoAlcance $tipo): string
    {
        return in_array($tipo, [TipoElementoAlcance::Epica, TipoElementoAlcance::Historia], true) ? 'una' : 'un';
    }
}
