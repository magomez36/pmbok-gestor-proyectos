<?php

namespace App\Services\Ejecucion;

use App\Models\Enums\EstadoTarea;
use App\Models\Tarea;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Avance y fechas reales de una actividad a partir de sus tareas (spec 007, FR-008; research D-02): media redondeada
 * de los avances, la primera fecha real de inicio y, solo con todas las tareas hechas, la última fecha real de fin.
 */
final class CalculoAvance
{
    /**
     * @param  Collection<int, Tarea>  $tareas
     * @return array{porcentaje_avance: int, inicio_real: CarbonImmutable|null, fin_real: CarbonImmutable|null}
     */
    public static function de(Collection $tareas): array
    {
        if ($tareas->isEmpty()) {
            return ['porcentaje_avance' => 0, 'inicio_real' => null, 'fin_real' => null];
        }

        $terminadas = $tareas->every(fn (Tarea $tarea) => $tarea->estado === EstadoTarea::Hecha);

        return [
            'porcentaje_avance' => (int) round((float) $tareas->avg('porcentaje_avance')),
            'inicio_real' => $tareas->pluck('inicio_real')->filter()->min(),
            'fin_real' => $terminadas ? $tareas->pluck('fin_real')->filter()->max() : null,
        ];
    }
}
