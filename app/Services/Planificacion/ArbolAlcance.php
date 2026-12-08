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
     * @param  Collection<int, ElementoAlcance>  $existentes  los elementos del proyecto
     */
    public static function errorDePadre(?string $padreId, ?string $elementoId, Collection $existentes): ?string
    {
        if ($padreId === null) {
            return null;
        }

        $padre = $existentes->firstWhere('id', $padreId);

        return $padre instanceof ElementoAlcance ? self::errorDeColocacion($padre, $elementoId, $existentes) : self::MENSAJE_PADRE_AJENO;
    }

    /**
     * Motivo por el que el elemento (null si es nuevo) no puede ir dentro de `$padre`: un ciclo, un padre que no admite
     * hijos o más niveles de los permitidos.
     *
     * @param  Collection<int, ElementoAlcance>  $existentes
     */
    private static function errorDeColocacion(ElementoAlcance $padre, ?string $elementoId, Collection $existentes): ?string
    {
        $propios = $elementoId === null ? [] : [$elementoId, ...array_map(fn (ElementoAlcance $e) => $e->id, self::descendientes($elementoId, $existentes))];
        $profundidad = $elementoId === null ? 1 : self::profundidad($elementoId, $existentes);

        return match (true) {
            in_array($padre->id, $propios, true) => self::MENSAJE_CICLO,
            ! self::admiteHijos($padre->tipo) => "«{$padre->codigo} {$padre->nombre}» es ".self::articulo($padre->tipo).' '.mb_strtolower($padre->tipo->etiqueta()).' y no admite elementos dentro: elige otro padre.',
            $padre->nivel + $profundidad > self::NIVEL_MAXIMO => self::MENSAJE_NIVELES,
            default => null,
        };
    }

    /**
     * Los elementos que cuelgan de `$id`, a cualquier profundidad, en el orden del árbol.
     *
     * @param  Collection<int, ElementoAlcance>  $existentes
     * @return list<ElementoAlcance>
     */
    public static function descendientes(string $id, Collection $existentes): array
    {
        $resultado = [];

        foreach (self::hijos($id, $existentes) as $hijo) {
            $resultado = [...$resultado, $hijo, ...self::descendientes($hijo->id, $existentes)];
        }

        return $resultado;
    }

    /**
     * Niveles del subárbol de `$id`, contando el propio elemento (una hoja tiene 1).
     *
     * @param  Collection<int, ElementoAlcance>  $existentes
     */
    public static function profundidad(string $id, Collection $existentes): int
    {
        $hijos = self::hijos($id, $existentes);

        return 1 + ($hijos === [] ? 0 : max(array_map(fn (ElementoAlcance $hijo) => self::profundidad($hijo->id, $existentes), $hijos)));
    }

    /**
     * El árbol ordenado (orden y después código), con la suma de puntos de las historias de cada nodo (null si no hay).
     *
     * @param  Collection<int, ElementoAlcance>  $existentes
     * @return list<array{elemento: ElementoAlcance, hijos: list<mixed>, puntos: int|null}>
     */
    public static function arbol(Collection $existentes, ?string $padreId = null): array
    {
        return array_map(function (ElementoAlcance $elemento) use ($existentes) {
            $hijos = self::arbol($existentes, $elemento->id);
            $puntosHijos = array_filter(array_map(fn (array $hijo) => $hijo['puntos'], $hijos), fn (?int $puntos) => $puntos !== null);
            $propios = $elemento->tipo === TipoElementoAlcance::Historia ? $elemento->estimacion_puntos : null;

            return [
                'elemento' => $elemento,
                'hijos' => $hijos,
                'puntos' => $propios ?? ($puntosHijos === [] ? null : array_sum($puntosHijos)),
            ];
        }, self::hijos($padreId, $existentes));
    }

    /**
     * Los elementos en el orden en que se recorre el árbol (para listas desplegables y la línea base de alcance).
     *
     * @param  Collection<int, ElementoAlcance>  $existentes
     * @return list<ElementoAlcance>
     */
    public static function enOrden(Collection $existentes): array
    {
        $resultado = [];

        foreach (self::hijos(null, $existentes) as $raiz) {
            $resultado = [...$resultado, $raiz, ...self::descendientes($raiz->id, $existentes)];
        }

        return $resultado;
    }

    /**
     * @param  Collection<int, ElementoAlcance>  $existentes
     * @return list<ElementoAlcance>
     */
    private static function hijos(?string $padreId, Collection $existentes): array
    {
        return $existentes->filter(fn (ElementoAlcance $elemento) => $elemento->padre_id === $padreId)
            ->sortBy([['orden', 'asc'], fn (ElementoAlcance $a, ElementoAlcance $b) => strnatcmp($a->codigo, $b->codigo)])
            ->values()->all();
    }

    private static function articulo(TipoElementoAlcance $tipo): string
    {
        return in_array($tipo, [TipoElementoAlcance::Epica, TipoElementoAlcance::Historia], true) ? 'una' : 'un';
    }
}
