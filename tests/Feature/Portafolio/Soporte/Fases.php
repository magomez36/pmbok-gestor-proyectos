<?php

namespace Tests\Feature\Portafolio\Soporte;

use App\Models\DefinicionEntregable;
use App\Models\EntregableProyecto;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Services\Portafolio\Fases\AprobacionFase;
use Carbon\CarbonImmutable;

/** Ayudas de los tests del motor de fases (spec 003, historia 3). */
final class Fases
{
    /** Marca como completos los entregables obligatorios activos de una fase del proyecto (su fase actual por defecto). */
    public static function completarObligatorios(Proyecto $proyecto, ?Fase $fase = null): void
    {
        $claves = DefinicionEntregable::query()->where('fase', ($fase ?? $proyecto->fase)->value)
            ->where('obligatorio', true)->where('activo', true)->pluck('clave');

        foreach ($claves as $clave) {
            EntregableProyecto::factory()->for($proyecto)->completado()->create(['clave' => $clave, 'fase' => $fase ?? $proyecto->fase]);
        }
    }

    public static function aprobacion(?CarbonImmutable $fecha = null): AprobacionFase
    {
        return new AprobacionFase($fecha ?? CarbonImmutable::today(), 'Rosa Vega', 'Sponsor', 'Acta aprobada en el comité de dirección.');
    }
}
