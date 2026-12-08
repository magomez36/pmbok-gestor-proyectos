<?php

namespace App\Services\Planificacion;

use App\Models\Actividad;
use App\Models\AsignacionRaci;
use App\Models\ElementoAlcance;
use App\Models\EntregableProducto;
use App\Models\Enums\TipoElementoAlcance;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Illuminate\Database\Eloquent\Collection;

/**
 * Alcance desglosado en una EDT/WBS o en un backlog (spec 006, historia 2; FR-007 a FR-010; data-model.md →
 * elementos_alcance; research D-12, D-19). Lo congela la aprobación (grupo `plan`).
 */
class AlcanceService
{
    public const SIN_ENFOQUE = 'Elige antes el enfoque de desarrollo: decide qué tipos de elementos tiene el alcance.';

    public const MENSAJE_RACI_AL_MOVER = 'Tiene roles en la matriz RACI, que solo es de los elementos de primer nivel: quítalos antes de moverlo dentro de otro elemento.';

    /** Campos que se registran en la bitácora. */
    private const CAMPOS = ['tipo', 'codigo', 'nombre', 'descripcion', 'padre_id', 'nivel', 'orden', 'estimacion_puntos', 'criterios_aceptacion'];

    public function __construct(
        private readonly BitacoraPlanificacion $bitacora,
        private readonly ReglasPlanificacion $reglas,
    ) {}

    /** @return Collection<int, ElementoAlcance> */
    public function elementos(Proyecto $proyecto): Collection
    {
        return ElementoAlcance::query()->where('proyecto_id', $proyecto->id)->get();
    }

    /**
     * @param  array{tipo: TipoElementoAlcance, codigo: string, nombre: string, descripcion: string|null, padre_id: string|null, orden: int, estimacion_puntos: int|null, criterios_aceptacion: list<string>}  $datos
     */
    public function crear(Proyecto $proyecto, array $datos): ElementoAlcance
    {
        return $this->reglas->cambiar($proyecto->id, ReglasPlanificacion::PLAN, function (Proyecto $proyecto) use ($datos) {
            $existentes = $this->elementos($proyecto);
            $atributos = $this->validar($proyecto, $datos, null, $existentes);

            $elemento = ElementoAlcance::query()->forceCreate([...$atributos, 'proyecto_id' => $proyecto->id]);
            $this->bitacora->alta('planificacion.elemento.creado', 'Alta de un elemento del alcance', self::elemento($elemento, $proyecto), $elemento->only(self::CAMPOS), $proyecto->id);

            return $elemento;
        });
    }

    /**
     * @param  array{tipo: TipoElementoAlcance, codigo: string, nombre: string, descripcion: string|null, padre_id: string|null, orden: int, estimacion_puntos: int|null, criterios_aceptacion: list<string>}  $datos
     */
    public function actualizar(ElementoAlcance $elemento, array $datos): ElementoAlcance
    {
        return $this->reglas->cambiar($elemento->proyecto_id, ReglasPlanificacion::PLAN, function (Proyecto $proyecto) use ($elemento, $datos) {
            $existentes = $this->elementos($proyecto);
            $atributos = $this->validar($proyecto, $datos, $elemento, $existentes);
            $cambiaDeNivel = $atributos['nivel'] !== $elemento->nivel;

            $elemento->fill($atributos)->save();
            $this->bitacora->edicion('planificacion.elemento.editado', 'Edición de un elemento del alcance', self::elemento($elemento, $proyecto), $elemento, $proyecto->id);

            if ($cambiaDeNivel) {
                $this->renivelarDescendientes($elemento, $existentes);
            }

            return $elemento;
        });
    }

    public function eliminar(ElementoAlcance $elemento): void
    {
        $this->reglas->cambiar($elemento->proyecto_id, ReglasPlanificacion::PLAN, function (Proyecto $proyecto) use ($elemento) {
            $this->reglas->exigir($this->impedimentoParaEliminar($elemento), 'elemento');

            $anteriores = $elemento->only(self::CAMPOS);
            $elemento->delete();
            $this->bitacora->baja('planificacion.elemento.eliminado', 'Baja de un elemento del alcance', self::elemento($elemento, $proyecto), $anteriores, $proyecto->id);
        });
    }

    /** Motivo por el que no se puede eliminar: tiene elementos dentro o lo referencian otros registros (FR-010). */
    public function impedimentoParaEliminar(ElementoAlcance $elemento): ?string
    {
        $cuenta = fn (string $modelo, string $campo) => $modelo::query()->where('proyecto_id', $elemento->proyecto_id)->where($campo, $elemento->id)->count();

        $cosas = array_values(array_filter([
            Referencias::texto($cuenta(ElementoAlcance::class, 'padre_id'), 'elemento dentro', 'elementos dentro'),
            Referencias::texto($cuenta(Actividad::class, 'elemento_alcance_id'), 'actividad del cronograma', 'actividades del cronograma'),
            Referencias::texto($cuenta(AsignacionRaci::class, 'elemento_alcance_id'), 'asignación RACI', 'asignaciones RACI'),
            Referencias::texto($cuenta(Tarea::class, 'elemento_alcance_id'), 'tarea', 'tareas'),
            Referencias::texto($cuenta(EntregableProducto::class, 'elemento_alcance_id'), 'entregable al cliente', 'entregables al cliente'),
        ]));

        return $cosas === [] ? null : 'No se puede eliminar: '.Referencias::frase(['tiene' => $cosas]).'.';
    }

    public static function elemento(ElementoAlcance $elemento, Proyecto $proyecto): ElementoAuditado
    {
        return new ElementoAuditado('Elemento del alcance', $elemento->id, "{$elemento->codigo} {$elemento->nombre} ({$proyecto->codigo})");
    }

    /**
     * Reglas que dependen de los demás datos del proyecto (D-23); devuelve los atributos que se guardan.
     *
     * @param  array{tipo: TipoElementoAlcance, codigo: string, nombre: string, descripcion: string|null, padre_id: string|null, orden: int, estimacion_puntos: int|null, criterios_aceptacion: list<string>}  $datos
     * @param  Collection<int, ElementoAlcance>  $existentes
     * @return array<string, mixed>
     */
    private function validar(Proyecto $proyecto, array $datos, ?ElementoAlcance $elemento, Collection $existentes): array
    {
        $plan = PlanProyecto::query()->where('proyecto_id', $proyecto->id)->first();
        $this->reglas->exigir($plan === null ? self::SIN_ENFOQUE : null);

        $permitidos = ArbolAlcance::tiposPermitidos($plan->enfoque);
        if (! in_array($datos['tipo'], $permitidos, true)) {
            $nombres = array_map(fn (TipoElementoAlcance $tipo) => $tipo->etiqueta(), $permitidos);
            $this->reglas->exigir('El enfoque '.mb_strtolower($plan->enfoque->etiqueta())." no admite elementos de tipo {$datos['tipo']->etiqueta()}: elige ".Referencias::lista($nombres, ' o ').'.', 'tipo');
        }

        $repetido = $existentes->first(fn (ElementoAlcance $otro) => mb_strtolower($otro->codigo) === mb_strtolower($datos['codigo']) && $otro->id !== $elemento?->id);
        $this->reglas->exigir($repetido === null ? null : "Ya hay un elemento con el código «{$repetido->codigo}» en el proyecto.", 'codigo');

        $this->reglas->exigir(ArbolAlcance::errorDePadre($datos['padre_id'], $elemento?->id, $existentes), 'padre_id');

        if ($elemento !== null && $elemento->padre_id === null && $datos['padre_id'] !== null
            && AsignacionRaci::query()->where('proyecto_id', $proyecto->id)->where('elemento_alcance_id', $elemento->id)->exists()) {
            $this->reglas->exigir(self::MENSAJE_RACI_AL_MOVER, 'padre_id');
        }

        $padre = $datos['padre_id'] === null ? null : $existentes->firstWhere('id', $datos['padre_id']);

        return [
            ...$datos,
            'nivel' => $padre === null ? 1 : $padre->nivel + 1,
            'estimacion_puntos' => $datos['tipo'] === TipoElementoAlcance::Historia ? $datos['estimacion_puntos'] : null,
        ];
    }

    /** @param  Collection<int, ElementoAlcance>  $existentes */
    private function renivelarDescendientes(ElementoAlcance $elemento, Collection $existentes): void
    {
        $niveles = [$elemento->id => $elemento->nivel];

        foreach (ArbolAlcance::descendientes($elemento->id, $existentes) as $descendiente) {
            $niveles[$descendiente->id] = $niveles[$descendiente->padre_id] + 1;
            $descendiente->update(['nivel' => $niveles[$descendiente->id]]);
        }
    }
}
