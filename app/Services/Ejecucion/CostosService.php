<?php

namespace App\Services\Ejecucion;

use App\Models\Catalogo;
use App\Models\CostoReal;
use App\Models\PartidaPresupuesto;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use App\Services\Planificacion\BitacoraPlanificacion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Costos reales que no son horas (spec 007, historia 3; FR-013; data-model.md → CostoReal). Junto con el costo de las
 * horas forman el costo real (AC) que usa la spec 008.
 */
class CostosService
{
    public const MENSAJE_TIPO = 'Elige un tipo del catálogo de tipos de costo.';

    public const MENSAJE_TAREA = 'Elige una tarea de este proyecto.';

    public const MENSAJE_PARTIDA = 'Elige una partida del presupuesto de este proyecto.';

    /** Campos que se registran en la bitácora. */
    private const CAMPOS = ['fecha', 'concepto', 'tipo', 'monto_centavos', 'tarea_id', 'partida_id'];

    public function __construct(
        private readonly ReglasEjecucion $reglas,
        private readonly BitacoraPlanificacion $bitacora,
    ) {}

    /** @return Collection<int, CostoReal> */
    public function listar(Proyecto $proyecto): Collection
    {
        return CostoReal::query()->where('proyecto_id', $proyecto->id)->orderBy('fecha', 'desc')->orderBy('created_at', 'desc')->get();
    }

    /** @param  array{fecha: CarbonImmutable, concepto: string, tipo: string, monto_centavos: int, tarea_id: string|null, partida_id: string|null}  $datos */
    public function registrar(Proyecto $proyecto, array $datos): CostoReal
    {
        return $this->reglas->cambiar($proyecto->id, ReglasEjecucion::TRABAJO, function (Proyecto $proyecto) use ($datos) {
            $this->validar($proyecto, $datos, null);

            $costo = CostoReal::query()->forceCreate([...$datos, 'proyecto_id' => $proyecto->id]);
            $this->bitacora->alta('ejecucion.costo.registrado', 'Registro de un costo real', self::elemento($costo, $proyecto), $costo->only(self::CAMPOS), $proyecto->id);

            return $costo;
        });
    }

    /** @param  array{fecha: CarbonImmutable, concepto: string, tipo: string, monto_centavos: int, tarea_id: string|null, partida_id: string|null}  $datos */
    public function actualizar(CostoReal $costo, array $datos): CostoReal
    {
        return $this->reglas->cambiar($costo->proyecto_id, ReglasEjecucion::TRABAJO, function (Proyecto $proyecto) use ($costo, $datos) {
            $this->validar($proyecto, $datos, $costo);

            $costo->fill($datos)->save();
            $this->bitacora->edicion('ejecucion.costo.editado', 'Edición de un costo real', self::elemento($costo, $proyecto), $costo, $proyecto->id);

            return $costo;
        });
    }

    public function eliminar(CostoReal $costo): void
    {
        $this->reglas->cambiar($costo->proyecto_id, ReglasEjecucion::TRABAJO, function (Proyecto $proyecto) use ($costo) {
            $anteriores = $costo->only(self::CAMPOS);
            $costo->delete();
            $this->bitacora->baja('ejecucion.costo.eliminado', 'Baja de un costo real', self::elemento($costo, $proyecto), $anteriores, $proyecto->id);
        });
    }

    public static function elemento(CostoReal $costo, Proyecto $proyecto): ElementoAuditado
    {
        return new ElementoAuditado('Costo real', $costo->id, "{$costo->concepto} ({$proyecto->codigo})");
    }

    /**
     * Un tipo que se desactivó en el catálogo se conserva si no cambia al editar.
     *
     * @param  array{fecha: CarbonImmutable, tipo: string, tarea_id: string|null, partida_id: string|null}  $datos
     */
    private function validar(Proyecto $proyecto, array $datos, ?CostoReal $costo): void
    {
        $this->reglas->exigir($datos['fecha']->greaterThan(Hoy::dia()) ? HorasService::MENSAJE_FECHA_FUTURA : null, 'fecha');

        $tipoValido = $datos['tipo'] === $costo?->tipo || in_array($datos['tipo'], Catalogo::claves(Catalogo::TIPOS_COSTO), true);
        $this->reglas->exigir($tipoValido ? null : self::MENSAJE_TIPO, 'tipo');

        $tarea = $datos['tarea_id'] === null || Tarea::query()->where('proyecto_id', $proyecto->id)->whereKey($datos['tarea_id'])->exists();
        $this->reglas->exigir($tarea ? null : self::MENSAJE_TAREA, 'tarea_id');

        $partida = $datos['partida_id'] === null || PartidaPresupuesto::query()->where('proyecto_id', $proyecto->id)->whereKey($datos['partida_id'])->exists();
        $this->reglas->exigir($partida ? null : self::MENSAJE_PARTIDA, 'partida_id');
    }
}
