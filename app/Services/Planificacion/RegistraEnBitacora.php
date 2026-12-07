<?php

namespace App\Services\Planificacion;

use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Illuminate\Database\Eloquent\Model;

/**
 * Altas, ediciones y bajas de la planificación en la bitácora (spec 006, FR-002; data-model.md → "Acciones que
 * registra la 006"). Se llama dentro de la transacción del cambio (`ReglasPlanificacion::cambiar`).
 *
 * @property-read Auditoria $auditoria
 */
trait RegistraEnBitacora
{
    /** @param  array<string, mixed>  $valores */
    protected function registrarAlta(string $accion, string $descripcion, ElementoAuditado $elemento, array $valores, string $proyectoId): void
    {
        $this->auditoria->registrar($accion, $descripcion, $elemento, Cambios::entre([], $valores, array_keys($valores)), proyectoId: $proyectoId);
    }

    /** Registra los cambios del último `save()` del modelo; una edición sin cambios no escribe nada. */
    protected function registrarEdicion(string $accion, string $descripcion, ElementoAuditado $elemento, Model $modelo, string $proyectoId): void
    {
        $cambios = Cambios::delModelo($modelo);

        if ($cambios !== []) {
            $this->auditoria->registrar($accion, $descripcion, $elemento, $cambios, proyectoId: $proyectoId);
        }
    }

    /** @param  array<string, mixed>  $anteriores */
    protected function registrarBaja(string $accion, string $descripcion, ElementoAuditado $elemento, array $anteriores, string $proyectoId): void
    {
        $this->auditoria->registrar($accion, $descripcion, $elemento, Cambios::entre($anteriores, [], array_keys($anteriores)), proyectoId: $proyectoId);
    }
}
