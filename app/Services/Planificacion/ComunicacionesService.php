<?php

namespace App\Services\Planificacion;

use App\Models\Comunicacion;
use App\Models\Interesado;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Illuminate\Database\Eloquent\Collection;

/**
 * Plan de comunicaciones (spec 006, historia 7; FR-023; data-model.md → comunicaciones). La audiencia son interesados
 * del registro de la spec 004, que no deja borrar a quien es audiencia. Se mantiene durante todo el proyecto (`vivo`).
 */
class ComunicacionesService
{
    use RegistraEnBitacora;

    public const MENSAJE_AUDIENCIA = 'Elige interesados del registro de este proyecto.';

    public const MENSAJE_RESPONSABLE = 'Elige un miembro del equipo de este proyecto.';

    /** Campos que se registran en la bitácora. */
    private const CAMPOS = ['informacion', 'interesado_ids', 'metodo', 'frecuencia', 'formato', 'responsable_miembro_id'];

    public function __construct(
        private readonly Auditoria $auditoria,
        private readonly ReglasPlanificacion $reglas,
    ) {}

    /** @return Collection<int, Comunicacion> */
    public function listar(Proyecto $proyecto): Collection
    {
        return Comunicacion::query()->where('proyecto_id', $proyecto->id)->orderBy('informacion')->get();
    }

    /** @return array<string, string> id del interesado => nombre, de los interesados del proyecto */
    public function audiencias(Proyecto $proyecto): array
    {
        return Interesado::query()->where('proyecto_id', $proyecto->id)->orderBy('nombre')->get()->pluck('nombre', 'id')->all();
    }

    /**
     * @param  array{informacion: string, interesado_ids: list<string>, metodo: string, frecuencia: string, formato: string, responsable_miembro_id: string|null}  $datos
     */
    public function crear(Proyecto $proyecto, array $datos): Comunicacion
    {
        return $this->reglas->cambiar($proyecto->id, ReglasPlanificacion::VIVO, function (Proyecto $proyecto) use ($datos) {
            $this->validar($proyecto, $datos);

            $comunicacion = Comunicacion::query()->forceCreate([...self::atributos($datos), 'proyecto_id' => $proyecto->id]);
            $this->registrarAlta('planificacion.comunicacion.creada', 'Alta de una comunicación', self::elemento($comunicacion, $proyecto), $comunicacion->only(self::CAMPOS), $proyecto->id);

            return $comunicacion;
        });
    }

    /**
     * @param  array{informacion: string, interesado_ids: list<string>, metodo: string, frecuencia: string, formato: string, responsable_miembro_id: string|null}  $datos
     */
    public function actualizar(Comunicacion $comunicacion, array $datos): Comunicacion
    {
        return $this->reglas->cambiar($comunicacion->proyecto_id, ReglasPlanificacion::VIVO, function (Proyecto $proyecto) use ($comunicacion, $datos) {
            $this->validar($proyecto, $datos);

            $comunicacion->fill(self::atributos($datos))->save();
            $this->registrarEdicion('planificacion.comunicacion.editada', 'Edición de una comunicación', self::elemento($comunicacion, $proyecto), $comunicacion, $proyecto->id);

            return $comunicacion;
        });
    }

    public function eliminar(Comunicacion $comunicacion): void
    {
        $this->reglas->cambiar($comunicacion->proyecto_id, ReglasPlanificacion::VIVO, function (Proyecto $proyecto) use ($comunicacion) {
            $anteriores = $comunicacion->only(self::CAMPOS);
            $comunicacion->delete();
            $this->registrarBaja('planificacion.comunicacion.eliminada', 'Baja de una comunicación', self::elemento($comunicacion, $proyecto), $anteriores, $proyecto->id);
        });
    }

    public static function elemento(Comunicacion $comunicacion, Proyecto $proyecto): ElementoAuditado
    {
        return new ElementoAuditado('Comunicación', $comunicacion->id, "{$comunicacion->informacion} ({$proyecto->codigo})");
    }

    /** @param  array{interesado_ids: list<string>, responsable_miembro_id: string|null}  $datos */
    private function validar(Proyecto $proyecto, array $datos): void
    {
        $ids = $datos['interesado_ids'];
        $delProyecto = Interesado::query()->where('proyecto_id', $proyecto->id)->whereIn('_id', $ids)->count();
        $this->reglas->exigir($ids !== [] && count(array_unique($ids)) === count($ids) && $delProyecto === count($ids) ? null : self::MENSAJE_AUDIENCIA, 'interesado_ids');

        if ($datos['responsable_miembro_id'] !== null) {
            $existe = MiembroEquipo::query()->where('proyecto_id', $proyecto->id)->whereKey($datos['responsable_miembro_id'])->exists();
            $this->reglas->exigir($existe ? null : self::MENSAJE_RESPONSABLE, 'responsable_miembro_id');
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
