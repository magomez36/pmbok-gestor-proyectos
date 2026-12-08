<?php

namespace App\Services\Control\Indicadores;

use App\Models\Actividad;
use App\Models\EntregableProducto;
use App\Models\LineaBase;
use App\Models\MiembroEquipo;
use App\Models\SolicitudCambio;
use Illuminate\Support\Collection;

/** Datos de un proyecto hasta la fecha de corte, listos para calcular sus indicadores (spec 008, research D-09). */
final readonly class DatosIndicadores
{
    /**
     * @param  Collection<int, Actividad>  $actividades
     * @param  Collection<int, EntregableProducto>  $presentados  presentados al cliente al menos una vez
     * @param  Collection<int, SolicitudCambio>  $cambios  decididos
     * @param  Collection<int, MiembroEquipo>  $miembros  dados de alta
     */
    public function __construct(
        public ?LineaBase $costo,
        public ?LineaBase $cronograma,
        public Collection $actividades,
        public int $costoReal,
        public Collection $presentados,
        public ?float $satisfaccion,
        public int $incidentesCliente,
        public Collection $cambios,
        public int $riesgosAltos,
        public int $lecciones,
        public Collection $miembros,
    ) {}
}
