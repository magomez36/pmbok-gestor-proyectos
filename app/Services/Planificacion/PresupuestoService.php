<?php

namespace App\Services\Planificacion;

use App\Models\Actividad;
use App\Models\Catalogo;
use App\Models\PartidaPresupuesto;
use App\Models\Proyecto;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\ElementoAuditado;

/**
 * Presupuesto por partidas (spec 006, historia 4; FR-016, FR-017; data-model.md → partidas_presupuesto). Las partidas
 * no las referencia nadie, así que se eliminan sin restricciones. Lo congela la aprobación (grupo `plan`).
 */
class PresupuestoService
{
    use RegistraEnBitacora;

    public const MENSAJE_CATEGORIA = 'Elige una categoría del catálogo de categorías de presupuesto.';

    public const MENSAJE_ACTIVIDAD = 'Elige una actividad del cronograma de este proyecto que no sea un hito.';

    /** Campos que se registran en la bitácora. */
    private const CAMPOS = ['categoria', 'descripcion', 'monto_centavos', 'actividad_id', 'es_reserva'];

    public function __construct(
        private readonly Auditoria $auditoria,
        private readonly ReglasPlanificacion $reglas,
    ) {}

    /**
     * @param  array{categoria: string, descripcion: string, monto_centavos: int, actividad_id: string|null, es_reserva: bool}  $datos
     */
    public function crear(Proyecto $proyecto, array $datos): PartidaPresupuesto
    {
        return $this->reglas->cambiar($proyecto->id, ReglasPlanificacion::PLAN, function (Proyecto $proyecto) use ($datos) {
            $this->validar($proyecto, $datos);

            $partida = PartidaPresupuesto::query()->forceCreate([...self::atributos($datos), 'proyecto_id' => $proyecto->id]);
            $this->registrarAlta('planificacion.partida.creada', 'Alta de una partida del presupuesto', self::elemento($partida, $proyecto), $partida->only(self::CAMPOS), $proyecto->id);

            return $partida;
        });
    }

    /**
     * @param  array{categoria: string, descripcion: string, monto_centavos: int, actividad_id: string|null, es_reserva: bool}  $datos
     */
    public function actualizar(PartidaPresupuesto $partida, array $datos): PartidaPresupuesto
    {
        return $this->reglas->cambiar($partida->proyecto_id, ReglasPlanificacion::PLAN, function (Proyecto $proyecto) use ($partida, $datos) {
            $this->validar($proyecto, $datos);

            $partida->fill(self::atributos($datos))->save();
            $this->registrarEdicion('planificacion.partida.editada', 'Edición de una partida del presupuesto', self::elemento($partida, $proyecto), $partida, $proyecto->id);

            return $partida;
        });
    }

    public function eliminar(PartidaPresupuesto $partida): void
    {
        $this->reglas->cambiar($partida->proyecto_id, ReglasPlanificacion::PLAN, function (Proyecto $proyecto) use ($partida) {
            $anteriores = $partida->only(self::CAMPOS);
            $partida->delete();
            $this->registrarBaja('planificacion.partida.eliminada', 'Baja de una partida del presupuesto', self::elemento($partida, $proyecto), $anteriores, $proyecto->id);
        });
    }

    public static function elemento(PartidaPresupuesto $partida, Proyecto $proyecto): ElementoAuditado
    {
        return new ElementoAuditado('Partida de presupuesto', $partida->id, "{$partida->descripcion} ({$proyecto->codigo})");
    }

    /** @param  array{categoria: string, descripcion: string, monto_centavos: int, actividad_id: string|null, es_reserva: bool}  $datos */
    private function validar(Proyecto $proyecto, array $datos): void
    {
        $categoriaValida = in_array($datos['categoria'], Catalogo::claves(Catalogo::CATEGORIAS_PRESUPUESTO), true);
        $this->reglas->exigir($categoriaValida ? null : self::MENSAJE_CATEGORIA, 'categoria');

        if ($datos['actividad_id'] !== null) {
            $existe = Actividad::query()->where('proyecto_id', $proyecto->id)->whereKey($datos['actividad_id'])->where('es_hito', false)->exists();
            $this->reglas->exigir($existe ? null : self::MENSAJE_ACTIVIDAD, 'actividad_id');
        }
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private static function atributos(array $datos): array
    {
        return array_intersect_key($datos, array_flip(self::CAMPOS));
    }
}
