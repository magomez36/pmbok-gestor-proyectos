<?php

namespace App\Services\Ejecucion;

use App\Models\ElementoAlcance;
use App\Models\EntregableProducto;
use App\Models\Enums\EstadoEntregableProducto;
use App\Models\Proyecto;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use App\Services\Planificacion\BitacoraPlanificacion;
use Illuminate\Database\Eloquent\Collection;

/**
 * Entregables presentados al cliente (spec 007, historia 5; FR-018 a FR-020; data-model.md → EntregableProducto;
 * research D-04, D-09). Un rechazo lo devuelve a trabajo con el motivo; la aceptación es definitiva. Cada presentación
 * guarda su decisión. Se gestionan en Ejecución, Seguimiento y control y Cierre (grupo `entrega`).
 */
class EntregasService
{
    public const MENSAJE_ELEMENTO = 'Elige un elemento del alcance de este proyecto.';

    public const MENSAJE_NO_EDITABLE = 'Solo se edita un entregable en trabajo o rechazado: este ya está presentado o aceptado.';

    public const MENSAJE_PRESENTADO = 'No se puede eliminar: ya se presentó al cliente y su historial forma parte del registro.';

    public const MENSAJE_NO_PRESENTABLE = 'Solo se presenta un entregable en trabajo o rechazado.';

    public const MENSAJE_NO_PRESENTADO = 'El entregable no está presentado: no hay ninguna presentación pendiente de decisión.';

    public const MENSAJE_YA_DECIDIDO = 'El cliente ya decidió sobre esta presentación: se conserva la primera decisión.';

    public const MENSAJE_MOTIVO = 'Escribe el motivo del rechazo.';

    /** Campos que se registran en la bitácora. */
    private const CAMPOS = ['nombre', 'descripcion', 'elemento_alcance_id', 'estado'];

    /** Estados desde los que se edita y se presenta. */
    private const EN_TRABAJO = [EstadoEntregableProducto::EnTrabajo, EstadoEntregableProducto::Rechazado];

    public function __construct(
        private readonly ReglasEjecucion $reglas,
        private readonly BitacoraPlanificacion $bitacora,
        private readonly Auditoria $auditoria,
    ) {}

    /** @return Collection<int, EntregableProducto> */
    public function listar(Proyecto $proyecto): Collection
    {
        return EntregableProducto::query()->where('proyecto_id', $proyecto->id)->orderBy('created_at')->get();
    }

    /** @param  array{nombre: string, descripcion: string|null, elemento_alcance_id: string|null}  $datos */
    public function crear(Proyecto $proyecto, array $datos): EntregableProducto
    {
        return $this->reglas->cambiar($proyecto->id, ReglasEjecucion::ENTREGA, function (Proyecto $proyecto) use ($datos) {
            $this->validar($proyecto, $datos);

            $entregable = EntregableProducto::query()->forceCreate([
                ...$datos,
                'proyecto_id' => $proyecto->id,
                'estado' => EstadoEntregableProducto::EnTrabajo,
                'presentaciones' => [],
                'aceptado_en' => null,
            ]);
            $this->bitacora->alta('ejecucion.entregable.creado', 'Alta de un entregable al cliente', self::elemento($entregable, $proyecto), $entregable->only(self::CAMPOS), $proyecto->id);

            return $entregable;
        });
    }

    /** @param  array{nombre: string, descripcion: string|null, elemento_alcance_id: string|null}  $datos */
    public function actualizar(EntregableProducto $entregable, array $datos): EntregableProducto
    {
        return $this->reglas->cambiar($entregable->proyecto_id, ReglasEjecucion::ENTREGA, function (Proyecto $proyecto) use ($entregable, $datos) {
            $entregable->refresh();
            $this->reglas->exigir(self::enTrabajo($entregable) ? null : self::MENSAJE_NO_EDITABLE, 'entregable');
            $this->validar($proyecto, $datos);

            $entregable->fill($datos)->save();
            $this->bitacora->edicion('ejecucion.entregable.editado', 'Edición de un entregable al cliente', self::elemento($entregable, $proyecto), $entregable, $proyecto->id);

            return $entregable;
        });
    }

    public function eliminar(EntregableProducto $entregable): void
    {
        $this->reglas->cambiar($entregable->proyecto_id, ReglasEjecucion::ENTREGA, function (Proyecto $proyecto) use ($entregable) {
            $entregable->refresh();
            $this->reglas->exigir($this->impedimentoParaEliminar($entregable), 'entregable');

            $anteriores = $entregable->only(self::CAMPOS);
            $entregable->delete();
            $this->bitacora->baja('ejecucion.entregable.eliminado', 'Baja de un entregable al cliente', self::elemento($entregable, $proyecto), $anteriores, $proyecto->id);
        });
    }

    /** Un entregable presentado alguna vez forma parte del historial y no se borra (FR-018). */
    public function impedimentoParaEliminar(EntregableProducto $entregable): ?string
    {
        return ($entregable->presentaciones ?? []) === [] ? null : self::MENSAJE_PRESENTADO;
    }

    /** Presenta al cliente un entregable en trabajo o rechazado: se añade una presentación pendiente de decisión. */
    public function presentar(EntregableProducto $entregable): EntregableProducto
    {
        return $this->reglas->cambiar($entregable->proyecto_id, ReglasEjecucion::ENTREGA, function (Proyecto $proyecto) use ($entregable) {
            $entregable->refresh();
            $this->reglas->exigir(self::enTrabajo($entregable) ? null : self::MENSAJE_NO_PRESENTABLE, 'entregable');

            $anterior = $entregable->estado;
            $entregable->presentaciones = [...($entregable->presentaciones ?? []), [
                'presentado_en' => now()->toIso8601ZuluString(),
                'resultado' => null,
                'decidido_en' => null,
                'decidido_por' => null,
                'motivo' => null,
            ]];
            $entregable->estado = EstadoEntregableProducto::Presentado;
            $entregable->save();

            $this->auditoria->registrar('ejecucion.entregable.presentado', 'Entregable presentado al cliente', self::elemento($entregable, $proyecto),
                Cambios::entre(['estado' => $anterior], ['estado' => $entregable->estado], ['estado']),
                ['presentacion' => count($entregable->presentaciones)], $proyecto->id);

            return $entregable;
        });
    }

    /**
     * Registra la decisión del cliente sobre la presentación pendiente (FR-019). Es una actualización condicional: si
     * otra decisión llegó antes (dos pestañas), no cambia nada y se avisa (FR-020).
     */
    public function decidir(EntregableProducto $entregable, bool $aceptado, string $decididoPor, ?string $motivo): EntregableProducto
    {
        return $this->reglas->cambiar($entregable->proyecto_id, ReglasEjecucion::ENTREGA, function (Proyecto $proyecto) use ($entregable, $aceptado, $decididoPor, $motivo) {
            $this->reglas->exigir($entregable->estado === EstadoEntregableProducto::Presentado ? null : self::MENSAJE_NO_PRESENTADO, 'entregable');
            $motivo = $aceptado ? null : trim((string) $motivo);
            $this->reglas->exigir($motivo === '' ? self::MENSAJE_MOTIVO : null, 'motivo');

            $estado = $aceptado ? EstadoEntregableProducto::Aceptado : EstadoEntregableProducto::Rechazado;
            $presentaciones = $entregable->presentaciones;
            $ultima = array_key_last($presentaciones);
            $presentaciones[$ultima] = [...$presentaciones[$ultima], 'resultado' => $estado->value, 'decidido_en' => now()->toIso8601ZuluString(), 'decidido_por' => $decididoPor, 'motivo' => $motivo];

            $cambiados = EntregableProducto::query()->whereKey($entregable->id)->where('estado', EstadoEntregableProducto::Presentado->value)
                ->update(['estado' => $estado->value, 'presentaciones' => $presentaciones, 'aceptado_en' => $aceptado ? now() : null]);
            $this->reglas->exigir($cambiados === 0 ? self::MENSAJE_YA_DECIDIDO : null, 'entregable');

            $entregable->refresh();
            $this->auditoria->registrar("ejecucion.entregable.{$estado->value}", $aceptado ? 'Entregable aceptado por el cliente' : 'Entregable rechazado por el cliente',
                self::elemento($entregable, $proyecto), Cambios::entre(['estado' => EstadoEntregableProducto::Presentado], ['estado' => $estado], ['estado']),
                ['decidido_por' => $decididoPor, 'motivo' => $motivo], $proyecto->id);

            return $entregable;
        });
    }

    public static function elemento(EntregableProducto $entregable, Proyecto $proyecto): ElementoAuditado
    {
        return new ElementoAuditado('Entregable al cliente', $entregable->id, "{$entregable->nombre} ({$proyecto->codigo})");
    }

    public static function enTrabajo(EntregableProducto $entregable): bool
    {
        return in_array($entregable->estado, self::EN_TRABAJO, true);
    }

    /** @param  array{elemento_alcance_id: string|null}  $datos */
    private function validar(Proyecto $proyecto, array $datos): void
    {
        $existe = $datos['elemento_alcance_id'] === null
            || ElementoAlcance::query()->where('proyecto_id', $proyecto->id)->whereKey($datos['elemento_alcance_id'])->exists();
        $this->reglas->exigir($existe ? null : self::MENSAJE_ELEMENTO, 'elemento_alcance_id');
    }
}
