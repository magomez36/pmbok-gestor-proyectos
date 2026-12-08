<?php

namespace App\Http\Controllers\Planificacion;

use App\Http\Requests\Planificacion\GuardarActividadRequest;
use App\Models\Actividad;
use App\Models\Proyecto;
use App\Services\Planificacion\AlcanceService;
use App\Services\Planificacion\ArbolAlcance;
use App\Services\Planificacion\CronogramaService;
use App\Services\Planificacion\EquipoService;
use App\Services\Planificacion\PlanoGantt;
use App\Services\Planificacion\ReglasDependencias;
use App\Services\Planificacion\ReglasPlanificacion;
use App\Services\Planificacion\ResumenPresupuesto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Cronograma con vista de Gantt (spec 006, historia 3; FR-011 a FR-015; contracts/rutas-http.md → cronograma). */
class CronogramaController extends ControladorPlanificacion
{
    private const LISTADO = 'planificacion.cronograma.index';

    /** Filas de dependencia del formulario sin JavaScript (research D-13). */
    private const FILAS_MINIMAS = 3;

    public function __construct(
        ReglasPlanificacion $reglas,
        private readonly CronogramaService $cronograma,
        private readonly AlcanceService $alcance,
        private readonly EquipoService $equipo,
    ) {
        parent::__construct($reglas);
    }

    public function index(Proyecto $proyecto): View
    {
        $actividades = $this->cronograma->listar($proyecto);

        return view('planificacion.cronograma.index', [
            ...$this->vista($proyecto, ReglasPlanificacion::PLAN),
            'actividades' => $actividades,
            'plano' => PlanoGantt::para($actividades->map(fn (Actividad $a) => ['id' => $a->id, 'inicio' => $a->inicio_planificado, 'fin' => $a->fin_planificado])->all()),
            'nombres' => $actividades->pluck('nombre', 'id')->all(),
            'elementos' => $this->alcance->elementos($proyecto)->mapWithKeys(fn ($e) => [$e->id => "{$e->codigo} {$e->nombre}"])->all(),
            'miembros' => $this->equipo->listar($proyecto)->pluck('nombre', 'id')->all(),
            'incumplidas' => ReglasDependencias::incumplidas(CronogramaService::paraReglas($actividades)),
            'avisoValor' => $actividades->isEmpty() ? null : ResumenPresupuesto::de($proyecto)->avisoValorPlanificado(),
        ]);
    }

    public function create(Proyecto $proyecto): View|RedirectResponse
    {
        return $this->sinPoderGestionar($proyecto, ReglasPlanificacion::PLAN, self::LISTADO) ?? $this->formulario($proyecto, null);
    }

    public function store(GuardarActividadRequest $request, Proyecto $proyecto): RedirectResponse
    {
        try {
            $this->cronograma->crear($proyecto, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', 'Actividad creada.');
    }

    public function edit(Proyecto $proyecto, string $actividad): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $actividad);

        return $this->sinPoderGestionar($proyecto, ReglasPlanificacion::PLAN, self::LISTADO) ?? $this->formulario($proyecto, $registro);
    }

    public function update(GuardarActividadRequest $request, Proyecto $proyecto, string $actividad): RedirectResponse
    {
        $registro = $this->delProyecto($proyecto, $actividad);

        try {
            $this->cronograma->actualizar($registro, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', 'Actividad actualizada.');
    }

    public function destroy(Proyecto $proyecto, string $actividad): RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $actividad);

        try {
            $this->cronograma->eliminar($registro);
        } catch (ValidationException $error) {
            return $this->trasError($error, 'planificacion.cronograma.edit', [$proyecto, $registro->id]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', 'Actividad eliminada.');
    }

    private function formulario(Proyecto $proyecto, ?Actividad $actividad): View
    {
        $elementos = [];
        foreach (ArbolAlcance::enOrden($this->alcance->elementos($proyecto)) as $elemento) {
            $elementos[$elemento->id] = str_repeat('— ', $elemento->nivel - 1)."{$elemento->codigo} {$elemento->nombre}";
        }

        $otras = $this->cronograma->listar($proyecto)->reject(fn (Actividad $otra) => $otra->id === $actividad?->id);
        $dependencias = old('dependencias', $actividad->dependencias ?? []);
        $filas = min(GuardarActividadRequest::MAXIMO_DEPENDENCIAS, max(self::FILAS_MINIMAS, count($dependencias) + 1));

        return view('planificacion.cronograma.formulario', [
            'proyecto' => $proyecto,
            'actividad' => $actividad,
            'elementos' => $elementos,
            'miembros' => $this->equipo->listar($proyecto)->pluck('nombre', 'id')->all(),
            'predecesoras' => $otras->pluck('nombre', 'id')->all(),
            'dependencias' => array_values($dependencias),
            'filas' => $filas,
            'orden' => $actividad->orden ?? (int) $otras->max('orden') + 1,
            'impedimentoEliminar' => $actividad === null ? null : $this->cronograma->impedimentoParaEliminar($actividad),
        ]);
    }

    /** La actividad, solo si es del proyecto de la ruta: si no, 404 (aislamiento, FR-029). */
    private function delProyecto(Proyecto $proyecto, string $id): Actividad
    {
        return Actividad::query()->where('proyecto_id', $proyecto->id)->findOrFail($id);
    }
}
