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

        $this->revisar($proyecto, 'control.control_cambios', $pendientes, 'No quedan solicitudes de cambio sin resolver.', 'Solicitudes de cambio sin resolver');
    }

    public function revisarRiesgos(Proyecto $proyecto): void
    {
        $atrasados = Riesgo::query()->where('proyecto_id', $proyecto->id)->where('estado', '!=', EstadoRiesgo::Cerrado->value)->get()
            ->reject(fn (Riesgo $riesgo) => self::alDia($riesgo))->count();

        $this->revisar($proyecto, 'control.seguimiento_riesgos', $atrasados, 'Cada riesgo abierto tiene un seguimiento de los últimos '.self::DIAS_SEGUIMIENTO.' días.', 'Riesgos abiertos sin seguimiento reciente');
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

    /** Completa el entregable si no queda nada pendiente; si no, lo reabre e indica cuánto falta. */
    private function revisar(Proyecto $proyecto, string $clave, int $pendientes, string $completo, string $falta): void
    {
        if ($pendientes === 0) {
            $this->entregables->completar($proyecto, $clave, $completo);

            return;
        }

        $this->entregables->reabrir($proyecto, $clave, "{$falta}: {$pendientes}.");
    }
}
