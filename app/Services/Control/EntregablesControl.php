<?php

namespace App\Services\Control;

use App\Models\Enums\EstadoRiesgo;
use App\Models\Enums\EstadoSolicitudCambio;
use App\Models\Proyecto;
use App\Models\Riesgo;
use App\Models\SolicitudCambio;
use App\Services\Portafolio\Fases\EntregablesDeFase;
use App\Services\Portafolio\Fases\ReferenciaEntregable;
use App\Support\Fechas;

/**
 * Cumplimiento de los entregables de Seguimiento y control (spec 008, FR-015; research D-07, D-08; data-model.md).
 * Participa en la transacción de quien llama.
 */
class EntregablesControl
{
    /** Días durante los que un seguimiento se considera reciente. */
    public const DIAS_SEGUIMIENTO = 30;

    public function __construct(private readonly EntregablesDeFase $entregables) {}

    public function medicionGuardada(Proyecto $proyecto, string $diaVisible): void
    {
        $this->entregables->completar($proyecto, 'control.valor_ganado', "Medición con fecha de corte {$diaVisible}.");
        $this->revisarCambios($proyecto);
    }

    public function revisarCambios(Proyecto $proyecto): void
    {
        $pendientes = SolicitudCambio::query()->where('proyecto_id', $proyecto->id)
            ->whereIn('estado', [EstadoSolicitudCambio::Registrada->value, EstadoSolicitudCambio::EnAnalisis->value])->count();

        $pendientes === 0
            ? $this->entregables->completar($proyecto, 'control.control_cambios', 'No quedan solicitudes de cambio sin resolver.')
            : $this->entregables->reabrir($proyecto, 'control.control_cambios', $pendientes === 1 ? 'Hay 1 solicitud de cambio sin resolver.' : "Hay {$pendientes} solicitudes de cambio sin resolver.");
    }

    public function revisarRiesgos(Proyecto $proyecto): void
    {
        $atrasados = Riesgo::query()->where('proyecto_id', $proyecto->id)->where('estado', '!=', EstadoRiesgo::Cerrado->value)->get()
            ->reject(fn (Riesgo $riesgo) => self::alDia($riesgo))->count();

        $atrasados === 0
            ? $this->entregables->completar($proyecto, 'control.seguimiento_riesgos', 'Cada riesgo abierto tiene un seguimiento de los últimos '.self::DIAS_SEGUIMIENTO.' días.')
            : $this->entregables->reabrir($proyecto, 'control.seguimiento_riesgos', $atrasados === 1 ? 'Falta el seguimiento de 1 riesgo abierto.' : "Falta el seguimiento de {$atrasados} riesgos abiertos.");
    }

    public function leccionRegistrada(Proyecto $proyecto, string $id, string $titulo): void
    {
        $this->entregables->completar($proyecto, 'control.lecciones_en_curso', "Última lección: {$titulo}.", new ReferenciaEntregable('Lección aprendida', $id, $titulo));
    }

    /** Si el riesgo está cerrado o su último seguimiento es reciente. */
    public static function alDia(Riesgo $riesgo): bool
    {
        $ultimo = collect($riesgo->seguimientos)->max('fecha');

        return $riesgo->estado === EstadoRiesgo::Cerrado
            || ($ultimo !== null && $ultimo >= Fechas::ahora()->subDays(self::DIAS_SEGUIMIENTO)->toDateString());
    }
}
