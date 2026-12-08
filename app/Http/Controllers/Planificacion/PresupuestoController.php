<?php

namespace App\Http\Controllers\Planificacion;

use App\Http\Requests\Planificacion\GuardarPartidaRequest;
use App\Models\Actividad;
use App\Models\Catalogo;
use App\Models\PartidaPresupuesto;
use App\Models\Proyecto;
use App\Services\Planificacion\PresupuestoService;
use App\Services\Planificacion\ReglasPlanificacion;
use App\Services\Planificacion\ResumenPresupuesto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Presupuesto por partidas (spec 006, historia 4; FR-016, FR-017; contracts/rutas-http.md → presupuesto). */
class PresupuestoController extends ControladorPlanificacion
{
    private const LISTADO = 'planificacion.presupuesto.index';

    public function __construct(ReglasPlanificacion $reglas, private readonly PresupuestoService $presupuesto)
    {
        parent::__construct($reglas);
    }

    public function index(Proyecto $proyecto): View
    {
        return view('planificacion.presupuesto.index', [
            ...$this->vista($proyecto, ReglasPlanificacion::PLAN),
            'resumen' => ResumenPresupuesto::de($proyecto),
            'actividades' => Actividad::query()->where('proyecto_id', $proyecto->id)->get()->pluck('nombre', 'id')->all(),
        ]);
    }

    public function create(Proyecto $proyecto): View|RedirectResponse
    {
        return $this->sinPoderGestionar($proyecto, ReglasPlanificacion::PLAN, self::LISTADO) ?? $this->formulario($proyecto, null);
    }

    public function store(GuardarPartidaRequest $request, Proyecto $proyecto): RedirectResponse
    {
        try {
            $this->presupuesto->crear($proyecto, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', 'Partida registrada.');
    }

    public function edit(Proyecto $proyecto, string $partida): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $partida);

        return $this->sinPoderGestionar($proyecto, ReglasPlanificacion::PLAN, self::LISTADO) ?? $this->formulario($proyecto, $registro);
    }

    public function update(GuardarPartidaRequest $request, Proyecto $proyecto, string $partida): RedirectResponse
    {
        $registro = $this->delProyecto($proyecto, $partida);

        try {
            $this->presupuesto->actualizar($registro, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', 'Partida actualizada.');
    }

    public function destroy(Proyecto $proyecto, string $partida): RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $partida);

        try {
            $this->presupuesto->eliminar($registro);
        } catch (ValidationException $error) {
            return $this->trasError($error, 'planificacion.presupuesto.edit', [$proyecto, $registro->id]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', 'Partida eliminada.');
    }

    private function formulario(Proyecto $proyecto, ?PartidaPresupuesto $partida): View
    {
        $activas = Catalogo::claves(Catalogo::CATEGORIAS_PRESUPUESTO);
        $categorias = array_filter(ResumenPresupuesto::nombresDeCategorias(), fn (string $clave) => in_array($clave, $activas, true), ARRAY_FILTER_USE_KEY);

        return view('planificacion.presupuesto.formulario', [
            'proyecto' => $proyecto,
            'partida' => $partida,
            'categorias' => $categorias,
            'actividades' => Actividad::query()->where('proyecto_id', $proyecto->id)->where('es_hito', false)->orderBy('inicio_planificado')->get()->pluck('nombre', 'id')->all(),
        ]);
    }

    /** La partida, solo si es del proyecto de la ruta: si no, 404 (aislamiento, FR-029). */
    private function delProyecto(Proyecto $proyecto, string $id): PartidaPresupuesto
    {
        return PartidaPresupuesto::query()->where('proyecto_id', $proyecto->id)->findOrFail($id);
    }
}
