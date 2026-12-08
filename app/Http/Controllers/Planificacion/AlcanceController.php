<?php

namespace App\Http\Controllers\Planificacion;

use App\Http\Requests\Planificacion\GuardarElementoRequest;
use App\Models\ElementoAlcance;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Services\Planificacion\AlcanceService;
use App\Services\Planificacion\ArbolAlcance;
use App\Services\Planificacion\PlanService;
use App\Services\Planificacion\ReglasPlanificacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Alcance: EDT/WBS o backlog (spec 006, historia 2; FR-007 a FR-010; contracts/rutas-http.md → alcance). */
class AlcanceController extends ControladorPlanificacion
{
    private const LISTADO = 'planificacion.alcance.index';

    public function __construct(
        ReglasPlanificacion $reglas,
        private readonly AlcanceService $alcance,
        private readonly PlanService $planes,
    ) {
        parent::__construct($reglas);
    }

    public function index(Proyecto $proyecto): View
    {
        $existentes = $this->alcance->elementos($proyecto);

        return view('planificacion.alcance.index', [
            ...$this->vista($proyecto, ReglasPlanificacion::PLAN),
            'plan' => $this->planes->delProyecto($proyecto),
            'arbol' => ArbolAlcance::arbol($existentes),
            'total' => $existentes->count(),
            'noEncajan' => $this->planes->elementosQueNoEncajan($proyecto)->pluck('id')->all(),
        ]);
    }

    public function create(Request $request, Proyecto $proyecto): View|RedirectResponse
    {
        return $this->sinPoderGestionar($proyecto, ReglasPlanificacion::PLAN, self::LISTADO)
            ?? $this->formulario($proyecto, null, $request->query('padre'));
    }

    public function store(GuardarElementoRequest $request, Proyecto $proyecto): RedirectResponse
    {
        try {
            $this->alcance->crear($proyecto, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', 'Elemento del alcance creado.');
    }

    public function edit(Proyecto $proyecto, string $elemento): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $elemento);

        return $this->sinPoderGestionar($proyecto, ReglasPlanificacion::PLAN, self::LISTADO)
            ?? $this->formulario($proyecto, $registro, null);
    }

    public function update(GuardarElementoRequest $request, Proyecto $proyecto, string $elemento): RedirectResponse
    {
        $registro = $this->delProyecto($proyecto, $elemento);

        try {
            $this->alcance->actualizar($registro, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', 'Elemento del alcance actualizado.');
    }

    public function destroy(Proyecto $proyecto, string $elemento): RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $elemento);

        try {
            $this->alcance->eliminar($registro);
        } catch (ValidationException $error) {
            return $this->trasError($error, 'planificacion.alcance.edit', [$proyecto, $registro->id]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', 'Elemento del alcance eliminado.');
    }

    private function formulario(Proyecto $proyecto, ?ElementoAlcance $elemento, mixed $padrePropuesto): View|RedirectResponse
    {
        $plan = PlanProyecto::query()->where('proyecto_id', $proyecto->id)->first();

        if ($plan === null) {
            return $this->volver(self::LISTADO, [$proyecto], AlcanceService::SIN_ENFOQUE);
        }

        $existentes = $this->alcance->elementos($proyecto);
        $excluidos = $elemento === null ? [] : [$elemento->id, ...array_map(fn (ElementoAlcance $e) => $e->id, ArbolAlcance::descendientes($elemento->id, $existentes))];
        $padres = [];
        foreach (ArbolAlcance::enOrden($existentes) as $candidato) {
            if (ArbolAlcance::admiteHijos($candidato->tipo) && $candidato->nivel < ArbolAlcance::NIVEL_MAXIMO && ! in_array($candidato->id, $excluidos, true)) {
                $padres[$candidato->id] = str_repeat('— ', $candidato->nivel - 1)."{$candidato->codigo} {$candidato->nombre}";
            }
        }

        // Al editar, el padre actual; al crear, el propuesto en la dirección (?padre=) si puede tener hijos.
        $propuesto = is_string($padrePropuesto) && isset($padres[$padrePropuesto]) ? $padrePropuesto : null;
        $padre = $elemento === null ? $propuesto : $elemento->padre_id;

        return view('planificacion.alcance.formulario', [
            'proyecto' => $proyecto,
            'elemento' => $elemento,
            'tipos' => ArbolAlcance::tiposPermitidos($plan->enfoque),
            'padres' => $padres,
            'padre' => $padre,
            'orden' => $elemento->orden ?? (int) $existentes->max('orden') + 1,
            'impedimentoEliminar' => $elemento === null ? null : $this->alcance->impedimentoParaEliminar($elemento),
        ]);
    }

    /** El elemento, solo si es del proyecto de la ruta: si no, 404 (aislamiento, FR-029). */
    private function delProyecto(Proyecto $proyecto, string $id): ElementoAlcance
    {
        return ElementoAlcance::query()->where('proyecto_id', $proyecto->id)->findOrFail($id);
    }
}
