<?php

namespace App\Services\Control;

use App\Models\Enums\EstadoSolicitudCambio;
use App\Models\LeccionAprendida;
use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Models\SolicitudCambio;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cuándo se puede cambiar la información de Seguimiento y control (spec 008, FR-006 a FR-008, FR-014, FR-017).
 *
 * Son reglas de estado, no de acceso (de eso se encargan los Gates `proyecto.*`). Cada una devuelve el motivo que lo
 * impide o null: los servicios lo lanzan, los controladores redirigen con él y las vistas ocultan la acción.
 */
class ReglasControl
{
    public const MENSAJE_CERRADO = 'El proyecto está cerrado: solo se puede consultar.';

    public const MENSAJE_SIN_LINEAS_BASE = 'El proyecto todavía no tiene líneas base: se aprueban al terminar la Planificación.';

    public const MENSAJE_DECIDIDA = 'La solicitud ya está decidida. Si hace falta otro cambio, registra una solicitud nueva.';

    public const MENSAJE_SIN_ANALISIS = 'Guarda el análisis de impacto antes de registrar la decisión.';

    public const MENSAJE_CONSOLIDADA = 'La lección ya está consolidada en el cierre: solo se puede consultar.';

    public function proyecto(Proyecto $proyecto): ?string
    {
        return $proyecto->estaCerrado() ? self::MENSAJE_CERRADO : null;
    }

    /** Medir y registrar cambios necesita algo con lo que comparar. */
    public function lineasBase(Proyecto $proyecto): ?string
    {
        $hay = LineaBase::query()->where('proyecto_id', $proyecto->id)->where('vigente', true)->exists();

        return $hay ? null : self::MENSAJE_SIN_LINEAS_BASE;
    }

    public function editarCambio(SolicitudCambio $solicitud): ?string
    {
        return in_array($solicitud->estado, [EstadoSolicitudCambio::Aprobada, EstadoSolicitudCambio::Rechazada], true) ? self::MENSAJE_DECIDIDA : null;
    }

    public function decidirCambio(SolicitudCambio $solicitud): ?string
    {
        return $this->editarCambio($solicitud) ?? ($solicitud->estado === EstadoSolicitudCambio::Registrada ? self::MENSAJE_SIN_ANALISIS : null);
    }

    public function editarLeccion(LeccionAprendida $leccion): ?string
    {
        return $leccion->consolidada ? self::MENSAJE_CONSOLIDADA : null;
    }

    /** Lanza el motivo como error de validación, si lo hay. */
    public function exigir(string $campo, ?string $impedimento): void
    {
        if ($impedimento !== null) {
            throw ValidationException::withMessages([$campo => $impedimento]);
        }
    }

    /**
     * Ejecuta un cambio en una transacción (FR-018), con el proyecto releído dentro de ella por si se cerró mientras tanto.
     *
     * @template T
     *
     * @param  Closure(Proyecto): T  $operacion
     * @return T
     */
    public function cambiar(string $proyectoId, Closure $operacion): mixed
    {
        return DB::connection('mongodb')->transaction(function () use ($proyectoId, $operacion) {
            $proyecto = Proyecto::query()->whereKey($proyectoId)->firstOrFail();
            $this->exigir('proyecto', $this->proyecto($proyecto));

            return $operacion($proyecto);
        });
    }
}
