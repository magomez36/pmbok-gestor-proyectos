<?php

namespace App\Services\Planificacion;

use App\Models\Actividad;
use App\Models\ElementoAlcance;
use App\Models\MiembroEquipo;
use App\Models\PartidaPresupuesto;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Cronograma: actividades, hitos y dependencias (spec 006, historia 3; FR-011 a FR-015; data-model.md → actividades;
 * research D-13). Solo escribe los datos planificados; el avance y las fechas reales son de la ejecución (spec 007).
 * Lo congela la aprobación (grupo `plan`).
 */
class CronogramaService
{
    use RegistraEnBitacora;

    public const MENSAJE_ELEMENTO = 'Elige un elemento del alcance de este proyecto.';

    public const MENSAJE_RESPONSABLE = 'Elige un miembro del equipo de este proyecto.';

    /** Campos que se registran en la bitácora. */
    private const CAMPOS = ['nombre', 'elemento_alcance_id', 'inicio_planificado', 'fin_planificado', 'es_hito', 'valor_planificado_centavos', 'responsable_miembro_id', 'orden', 'dependencias'];

    public function __construct(
        private readonly Auditoria $auditoria,
        private readonly ReglasPlanificacion $reglas,
    ) {}

    /** @return Collection<int, Actividad> */
    public function listar(Proyecto $proyecto): Collection
    {
        return Actividad::query()->where('proyecto_id', $proyecto->id)->orderBy('inicio_planificado')->orderBy('orden')->orderBy('nombre')->get();
    }

    /**
     * @param  array{nombre: string, elemento_alcance_id: string|null, inicio_planificado: CarbonImmutable, fin_planificado: CarbonImmutable, es_hito: bool, valor_planificado_centavos: int, responsable_miembro_id: string|null, orden: int, dependencias: list<array{actividad_id: string, tipo: string, desfase_dias: int}>}  $datos
     */
    public function crear(Proyecto $proyecto, array $datos): Actividad
    {
        return $this->reglas->cambiar($proyecto->id, ReglasPlanificacion::PLAN, function (Proyecto $proyecto) use ($datos) {
            $this->validar($proyecto, $datos, null);

            $actividad = Actividad::query()->forceCreate([
                ...self::atributos($datos),
                'proyecto_id' => $proyecto->id,
                'porcentaje_avance' => 0,
                'inicio_real' => null,
                'fin_real' => null,
                'hito_cumplido_en' => null,
            ]);
            $this->registrarAlta('planificacion.actividad.creada', 'Alta de una actividad del cronograma', self::elemento($actividad, $proyecto), $actividad->only(self::CAMPOS), $proyecto->id);

            return $actividad;
        });
    }

    /**
     * @param  array{nombre: string, elemento_alcance_id: string|null, inicio_planificado: CarbonImmutable, fin_planificado: CarbonImmutable, es_hito: bool, valor_planificado_centavos: int, responsable_miembro_id: string|null, orden: int, dependencias: list<array{actividad_id: string, tipo: string, desfase_dias: int}>}  $datos
     */
    public function actualizar(Actividad $actividad, array $datos): Actividad
    {
        return $this->reglas->cambiar($actividad->proyecto_id, ReglasPlanificacion::PLAN, function (Proyecto $proyecto) use ($actividad, $datos) {
            $this->validar($proyecto, $datos, $actividad);

            $actividad->fill(self::atributos($datos))->save();
            $this->registrarEdicion('planificacion.actividad.editada', 'Edición de una actividad del cronograma', self::elemento($actividad, $proyecto), $actividad, $proyecto->id);

            return $actividad;
        });
    }

    public function eliminar(Actividad $actividad): void
    {
        $this->reglas->cambiar($actividad->proyecto_id, ReglasPlanificacion::PLAN, function (Proyecto $proyecto) use ($actividad) {
            $this->reglas->exigir($this->impedimentoParaEliminar($actividad), 'actividad');

            $anteriores = $actividad->only(self::CAMPOS);
            $actividad->delete();
            $this->registrarBaja('planificacion.actividad.eliminada', 'Baja de una actividad del cronograma', self::elemento($actividad, $proyecto), $anteriores, $proyecto->id);
        });
    }

    /** Motivo por el que no se puede eliminar: tiene sucesoras, partidas o tareas (FR-015). */
    public function impedimentoParaEliminar(Actividad $actividad): ?string
    {
        $sucesoras = Actividad::query()->where('proyecto_id', $actividad->proyecto_id)->where('dependencias.actividad_id', $actividad->id)->orderBy('nombre')->pluck('nombre')->all();
        $cuenta = fn (string $modelo) => $modelo::query()->where('proyecto_id', $actividad->proyecto_id)->where('actividad_id', $actividad->id)->count();

        $porVerbo = array_filter([
            'es predecesora de' => array_map(fn (string $nombre) => "«{$nombre}»", $sucesoras),
            'tiene' => array_values(array_filter([
                Referencias::texto($cuenta(PartidaPresupuesto::class), 'partida del presupuesto', 'partidas del presupuesto'),
                Referencias::texto($cuenta(Tarea::class), 'tarea', 'tareas'),
            ])),
        ]);

        return $porVerbo === [] ? null : 'No se puede eliminar: '.Referencias::frase($porVerbo).'.';
    }

    /**
     * El cronograma en el formato de ReglasDependencias.
     *
     * @param  iterable<Actividad>  $actividades
     * @return list<array{id: string, nombre: string, inicio: string, fin: string, dependencias: list<array{actividad_id: string, tipo: string, desfase_dias: int}>}>
     */
    public static function paraReglas(iterable $actividades): array
    {
        $resultado = [];
        foreach ($actividades as $actividad) {
            $resultado[] = [
                'id' => $actividad->id,
                'nombre' => $actividad->nombre,
                'inicio' => $actividad->inicio_planificado->toDateString(),
                'fin' => $actividad->fin_planificado->toDateString(),
                'dependencias' => $actividad->dependencias ?? [],
            ];
        }

        return $resultado;
    }

    public static function elemento(Actividad $actividad, Proyecto $proyecto): ElementoAuditado
    {
        return new ElementoAuditado('Actividad', $actividad->id, "{$actividad->nombre} ({$proyecto->codigo})");
    }

    /**
     * Reglas que dependen de los demás datos del proyecto (D-23).
     *
     * @param  array{nombre: string, elemento_alcance_id: string|null, inicio_planificado: CarbonImmutable, fin_planificado: CarbonImmutable, es_hito: bool, valor_planificado_centavos: int, responsable_miembro_id: string|null, orden: int, dependencias: list<array{actividad_id: string, tipo: string, desfase_dias: int}>}  $datos
     */
    private function validar(Proyecto $proyecto, array $datos, ?Actividad $actividad): void
    {
        if ($datos['elemento_alcance_id'] !== null) {
            $existe = ElementoAlcance::query()->where('proyecto_id', $proyecto->id)->whereKey($datos['elemento_alcance_id'])->exists();
            $this->reglas->exigir($existe ? null : self::MENSAJE_ELEMENTO, 'elemento_alcance_id');
        }

        if ($datos['responsable_miembro_id'] !== null) {
            $existe = MiembroEquipo::query()->where('proyecto_id', $proyecto->id)->whereKey($datos['responsable_miembro_id'])->exists();
            $this->reglas->exigir($existe ? null : self::MENSAJE_RESPONSABLE, 'responsable_miembro_id');
        }

        $editada = [
            'id' => $actividad->id ?? '',
            'nombre' => $datos['nombre'],
            'inicio' => $datos['inicio_planificado']->toDateString(),
            'fin' => $datos['fin_planificado']->toDateString(),
            'dependencias' => $datos['dependencias'],
        ];
        $resto = array_values(array_filter(self::paraReglas($this->listar($proyecto)), fn (array $otra) => $otra['id'] !== $editada['id']));

        $this->reglas->exigir(ReglasDependencias::error($editada, [...$resto, ...($actividad === null ? [] : [$editada])]), 'dependencias');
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
