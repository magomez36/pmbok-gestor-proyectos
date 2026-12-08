<?php

namespace App\Services\Planificacion;

use App\Models\AsignacionRaci;
use App\Models\ElementoAlcance;
use App\Models\Enums\RolRaci;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambio;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as Coleccion;

/**
 * Matriz RACI: rol de cada miembro del equipo sobre cada elemento de primer nivel del alcance (spec 006, historia 5;
 * FR-018, FR-019; data-model.md → asignaciones_raci; research D-02, D-15). Se mantiene mientras dure el proyecto
 * (grupo `vivo`).
 */
class RaciService
{
    public const MENSAJE_UN_APROBADOR = 'Cada elemento tiene como máximo un Aprobador.';

    public const MENSAJE_MIEMBRO = 'Elige miembros del equipo de este proyecto.';

    public const MENSAJE_PRIMER_NIVEL = 'La matriz RACI solo tiene los elementos de primer nivel del alcance.';

    public function __construct(
        private readonly Auditoria $auditoria,
        private readonly ReglasPlanificacion $reglas,
    ) {}

    /**
     * Filas (elementos de primer nivel con el rol de cada miembro y lo que les falta) y columnas (el equipo sin fecha
     * de baja más los dados de baja que conservan algún rol).
     *
     * @return array{filas: list<array{elemento: ElementoAlcance, roles: array<string, RolRaci>, faltante: string|null}>, miembros: Collection<int, MiembroEquipo>}
     */
    public function matriz(Proyecto $proyecto): array
    {
        $elementos = ElementoAlcance::query()->where('proyecto_id', $proyecto->id)->whereNull('padre_id')->get()
            ->sortBy([['orden', 'asc'], fn (ElementoAlcance $a, ElementoAlcance $b) => strnatcmp($a->codigo, $b->codigo)])->values();
        $asignaciones = AsignacionRaci::query()->where('proyecto_id', $proyecto->id)->whereIn('elemento_alcance_id', $elementos->pluck('id')->all())->get();
        $conRol = $asignaciones->pluck('miembro_id')->unique()->all();

        $miembros = MiembroEquipo::query()->where('proyecto_id', $proyecto->id)->orderBy('nombre')->get()
            ->filter(fn (MiembroEquipo $miembro) => $miembro->fecha_baja === null || in_array($miembro->id, $conRol, true))->values();

        $filas = $elementos->map(function (ElementoAlcance $elemento) use ($asignaciones) {
            $roles = $asignaciones->where('elemento_alcance_id', $elemento->id)->mapWithKeys(fn (AsignacionRaci $a) => [$a->miembro_id => $a->rol])->all();

            return ['elemento' => $elemento, 'roles' => $roles, 'faltante' => ReglaRaci::faltante($roles)];
        })->all();

        return ['filas' => $filas, 'miembros' => $miembros];
    }

    /**
     * Fija los roles de una fila: crea, cambia o quita una asignación por miembro (null = sin rol).
     *
     * @param  array<string, RolRaci|null>  $roles  miembro_id => rol
     */
    public function guardar(ElementoAlcance $elemento, array $roles): void
    {
        $this->reglas->cambiar($elemento->proyecto_id, ReglasPlanificacion::VIVO, function (Proyecto $proyecto) use ($elemento, $roles) {
            $this->reglas->exigir($elemento->padre_id === null ? null : self::MENSAJE_PRIMER_NIVEL, 'raci');

            $miembros = MiembroEquipo::query()->where('proyecto_id', $proyecto->id)->get()->keyBy('id');
            $this->reglas->exigir(array_diff(array_keys($roles), $miembros->keys()->all()) === [] ? null : self::MENSAJE_MIEMBRO, 'roles');
            $aprobadores = count(array_filter($roles, fn (?RolRaci $rol) => $rol === RolRaci::Aprobador));
            $this->reglas->exigir($aprobadores > 1 ? self::MENSAJE_UN_APROBADOR : null, 'roles');

            $actuales = AsignacionRaci::query()->where('proyecto_id', $proyecto->id)->where('elemento_alcance_id', $elemento->id)->get()->keyBy('miembro_id');
            $antes = self::porNombre($actuales->map(fn (AsignacionRaci $a) => $a->rol)->all(), $miembros);

            foreach ($roles as $miembroId => $rol) {
                $actual = $actuales->get($miembroId);
                match (true) {
                    $rol === null => $actual?->delete(),
                    $actual === null => AsignacionRaci::query()->forceCreate(['proyecto_id' => $proyecto->id, 'elemento_alcance_id' => $elemento->id, 'miembro_id' => $miembroId, 'rol' => $rol]),
                    default => $actual->update(['rol' => $rol]),
                };
            }

            $despues = self::porNombre(array_filter([...$actuales->map(fn (AsignacionRaci $a) => $a->rol)->all(), ...$roles], fn (?RolRaci $rol) => $rol !== null), $miembros);

            if ($antes !== $despues) {
                $this->auditoria->registrar('planificacion.raci.actualizada', 'Roles RACI de un elemento del alcance', AlcanceService::elemento($elemento, $proyecto), [new Cambio('roles', $antes, $despues)], proyectoId: $proyecto->id);
            }
        });
    }

    /**
     * Roles por nombre del miembro y en orden alfabético, para la bitácora: ["Ana" => "A", "Luis" => "R"].
     *
     * @param  array<string, RolRaci|null>  $roles
     * @param  Coleccion<string, MiembroEquipo>  $miembros
     * @return array<string, string>
     */
    private static function porNombre(array $roles, Coleccion $miembros): array
    {
        $resultado = [];
        foreach ($roles as $miembroId => $rol) {
            if ($rol !== null) {
                $resultado[$miembros->get($miembroId)->nombre ?? $miembroId] = $rol->value;
            }
        }
        ksort($resultado);

        return $resultado;
    }
}
