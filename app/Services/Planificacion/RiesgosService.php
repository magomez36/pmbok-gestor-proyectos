<?php

namespace App\Services\Planificacion;

use App\Models\Catalogo;
use App\Models\Enums\EstadoRiesgo;
use App\Models\Enums\EstrategiaRiesgo;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\Riesgo;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use MongoDB\Driver\Exception\BulkWriteException;

/**
 * Registro de riesgos (spec 006, historia 6; FR-020 a FR-022; data-model.md → riesgos; research D-03, D-09). La 006
 * registra y edita los riesgos; su estado y su seguimiento son de la spec 008. Se mantiene durante todo el proyecto
 * (grupo `vivo`).
 */
class RiesgosService
{
    use RegistraEnBitacora;

    public const MENSAJE_TIPO = 'Elige un tipo del catálogo de tipos de riesgo.';

    public const MENSAJE_RESPONSABLE = 'Elige un miembro del equipo de este proyecto.';

    public const MENSAJE_CON_SEGUIMIENTO = 'No se puede eliminar: ya tiene seguimiento en Seguimiento y control. Si ya no aplica, ciérralo allí.';

    /** Campos que se registran en la bitácora. */
    private const CAMPOS = ['codigo', 'descripcion', 'tipo', 'probabilidad', 'impacto', 'severidad', 'estrategia', 'plan_respuesta', 'responsable_miembro_id', 'disparadores'];

    public function __construct(
        private readonly Auditoria $auditoria,
        private readonly ReglasPlanificacion $reglas,
    ) {}

    /** @return Collection<int, Riesgo> */
    public function listar(Proyecto $proyecto): Collection
    {
        return Riesgo::query()->where('proyecto_id', $proyecto->id)->orderBy('severidad', 'desc')->orderBy('codigo')->get();
    }

    /** @return array{alta: int, media: int, baja: int} */
    public function porNivel(Proyecto $proyecto): array
    {
        $niveles = ['alta' => 0, 'media' => 0, 'baja' => 0];
        foreach (Riesgo::query()->where('proyecto_id', $proyecto->id)->pluck('severidad') as $severidad) {
            $niveles[NivelRiesgo::deSeveridad((int) $severidad)->value]++;
        }

        return $niveles;
    }

    /**
     * Registra el riesgo con el siguiente código; si otro alta se adelantó con el mismo código (índice único
     * `riesgos_codigo_unique`), lo intenta una vez más (D-09).
     *
     * @param  array{descripcion: string, tipo: string, probabilidad: int, impacto: int, estrategia: EstrategiaRiesgo, plan_respuesta: string, responsable_miembro_id: string, disparadores: list<string>}  $datos
     */
    public function crear(Proyecto $proyecto, array $datos): Riesgo
    {
        try {
            return $this->registrar($proyecto, $datos);
        } catch (BulkWriteException|UniqueConstraintViolationException) {
            return $this->registrar($proyecto, $datos);
        }
    }

    /**
     * @param  array{descripcion: string, tipo: string, probabilidad: int, impacto: int, estrategia: EstrategiaRiesgo, plan_respuesta: string, responsable_miembro_id: string, disparadores: list<string>}  $datos
     */
    public function actualizar(Riesgo $riesgo, array $datos): Riesgo
    {
        return $this->reglas->cambiar($riesgo->proyecto_id, ReglasPlanificacion::VIVO, function (Proyecto $proyecto) use ($riesgo, $datos) {
            $this->validar($proyecto, $datos);

            $riesgo->fill(self::atributos($datos))->save();
            $this->registrarEdicion('planificacion.riesgo.editado', 'Edición de un riesgo', self::elemento($riesgo, $proyecto), $riesgo, $proyecto->id);

            return $riesgo;
        });
    }

    public function eliminar(Riesgo $riesgo): void
    {
        $this->reglas->cambiar($riesgo->proyecto_id, ReglasPlanificacion::VIVO, function (Proyecto $proyecto) use ($riesgo) {
            $this->reglas->exigir($this->impedimentoParaEliminar($riesgo), 'riesgo');

            $anteriores = $riesgo->only(self::CAMPOS);
            $riesgo->delete();
            $this->registrarBaja('planificacion.riesgo.eliminado', 'Baja de un riesgo', self::elemento($riesgo, $proyecto), $anteriores, $proyecto->id);
        });
    }

    /** Un riesgo con seguimiento (spec 008) forma parte del historial y no se borra (FR-022). */
    public function impedimentoParaEliminar(Riesgo $riesgo): ?string
    {
        return ($riesgo->seguimientos ?? []) !== [] || $riesgo->estado !== EstadoRiesgo::Identificado ? self::MENSAJE_CON_SEGUIMIENTO : null;
    }

    public static function elemento(Riesgo $riesgo, Proyecto $proyecto): ElementoAuditado
    {
        return new ElementoAuditado('Riesgo', $riesgo->id, "{$riesgo->codigo} ({$proyecto->codigo})");
    }

    /** R-01, R-02…: el siguiente al mayor código del proyecto. */
    protected function siguienteCodigo(Proyecto $proyecto): string
    {
        $mayor = Riesgo::query()->where('proyecto_id', $proyecto->id)->pluck('codigo')
            ->map(fn (string $codigo) => preg_match('/^R-(\d+)$/', $codigo, $partes) === 1 ? (int) $partes[1] : 0)
            ->max() ?? 0;

        return sprintf('R-%02d', $mayor + 1);
    }

    /**
     * @param  array{descripcion: string, tipo: string, probabilidad: int, impacto: int, estrategia: EstrategiaRiesgo, plan_respuesta: string, responsable_miembro_id: string, disparadores: list<string>}  $datos
     */
    private function registrar(Proyecto $proyecto, array $datos): Riesgo
    {
        return $this->reglas->cambiar($proyecto->id, ReglasPlanificacion::VIVO, function (Proyecto $proyecto) use ($datos) {
            $this->validar($proyecto, $datos);

            $riesgo = Riesgo::query()->forceCreate([
                ...self::atributos($datos),
                'proyecto_id' => $proyecto->id,
                'codigo' => $this->siguienteCodigo($proyecto),
                'estado' => EstadoRiesgo::Identificado,
                'seguimientos' => [],
            ]);
            $this->registrarAlta('planificacion.riesgo.creado', 'Alta de un riesgo', self::elemento($riesgo, $proyecto), $riesgo->only(self::CAMPOS), $proyecto->id);

            return $riesgo;
        });
    }

    /** @param  array{tipo: string, responsable_miembro_id: string}  $datos */
    private function validar(Proyecto $proyecto, array $datos): void
    {
        $this->reglas->exigir(in_array($datos['tipo'], Catalogo::claves(Catalogo::TIPOS_RIESGO), true) ? null : self::MENSAJE_TIPO, 'tipo');

        $existe = MiembroEquipo::query()->where('proyecto_id', $proyecto->id)->whereKey($datos['responsable_miembro_id'])->exists();
        $this->reglas->exigir($existe ? null : self::MENSAJE_RESPONSABLE, 'responsable_miembro_id');
    }

    /**
     * La severidad se calcula aquí, en cada alta y edición (FR-021).
     *
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private static function atributos(array $datos): array
    {
        return [
            ...array_intersect_key($datos, array_flip(self::CAMPOS)),
            'severidad' => (int) $datos['probabilidad'] * (int) $datos['impacto'],
        ];
    }
}
