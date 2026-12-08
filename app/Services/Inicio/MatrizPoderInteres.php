<?php

namespace App\Services\Inicio;

use App\Models\Interesado;
use Illuminate\Support\Collection;

/**
 * Matriz de poder e interés (spec 004, historia 4; FR-012 a FR-014; research D-13).
 *
 * Agrupa los interesados en los cuatro cuadrantes, siempre presentes y en el orden de la matriz clásica
 * (fila de poder alto primero; en cada fila, de interés bajo a alto), que es también el orden del HTML.
 */
final class MatrizPoderInteres
{
    /**
     * @param  iterable<Interesado>  $interesados
     * @return list<array{cuadrante: CuadranteInteresado, interesados: Collection<int, Interesado>}>
     */
    public static function agrupar(iterable $interesados): array
    {
        $porCuadrante = collect($interesados)
            ->sortBy(fn (Interesado $interesado) => mb_strtolower($interesado->nombre))
            ->groupBy(fn (Interesado $interesado) => CuadranteInteresado::deNiveles($interesado->poder, $interesado->interes)->value);

        return array_map(fn (CuadranteInteresado $cuadrante) => [
            'cuadrante' => $cuadrante,
            'interesados' => $porCuadrante->get($cuadrante->value, collect())->values(),
        ], CuadranteInteresado::ordenMatriz());
    }
}
