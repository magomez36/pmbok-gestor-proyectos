<?php

namespace App\Http\Controllers\Planificacion;

use App\Http\Requests\Planificacion\GuardarCriterioRequest;
use App\Models\Proyecto;
use App\Services\Planificacion\PlanService;
use App\Services\Planificacion\ReglasPlanificacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Criterios de calidad y de aceptación (spec 006, historia 8; FR-024; contracts/rutas-http.md → criterios). */
class CriterioController extends ControladorPlanificacion
{
    private const LISTADO = 'planificacion.criterios.index';

    private const NOMBRES = ['calidad' => 'Criterio de calidad', 'aceptacion' => 'Criterio de aceptación'];

    public function __construct(ReglasPlanificacion $reglas, private readonly PlanService $planes)
    {
        parent::__construct($reglas);
    }

    public function index(Proyecto $proyecto): View
    {
        return view('planificacion.criterios.index', [...$this->vista($proyecto, ReglasPlanificacion::PLAN), 'plan' => $this->planes->delProyecto($proyecto)]);
    }

    public function create(Proyecto $proyecto, string $tipo): View|RedirectResponse
    {
        $this->tipoValido($tipo);

        return $this->sinPoderGestionar($proyecto, ReglasPlanificacion::PLAN, self::LISTADO)
            ?? ($this->planes->delProyecto($proyecto) === null
                ? $this->volver(self::LISTADO, [$proyecto], PlanService::SIN_PLAN)
                : view('planificacion.criterios.formulario', ['proyecto' => $proyecto, 'tipo' => $tipo, 'indice' => null, 'criterio' => null]));
    }

    public function store(GuardarCriterioRequest $request, Proyecto $proyecto, string $tipo): RedirectResponse
    {
        $this->tipoValido($tipo);

        try {
            $this->planes->agregarCriterio($proyecto, $tipo, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', self::NOMBRES[$tipo].' añadido.');
    }

    public function edit(Proyecto $proyecto, string $tipo, int $indice): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $criterio = $this->criterio($proyecto, $tipo, $indice);

        return $this->sinPoderGestionar($proyecto, ReglasPlanificacion::PLAN, self::LISTADO)
            ?? view('planificacion.criterios.formulario', ['proyecto' => $proyecto, 'tipo' => $tipo, 'indice' => $indice, 'criterio' => $criterio]);
    }

    public function update(GuardarCriterioRequest $request, Proyecto $proyecto, string $tipo, int $indice): RedirectResponse
    {
        $this->tipoValido($tipo);

        try {
            $this->planes->editarCriterio($proyecto, $tipo, $indice, $request->original(), $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', self::NOMBRES[$tipo].' actualizado.');
    }

    public function destroy(Request $request, Proyecto $proyecto, string $tipo, int $indice): RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $this->tipoValido($tipo);

        try {
            $this->planes->eliminarCriterio($proyecto, $tipo, $indice, (string) $request->query('original', ''));
        } catch (ValidationException $error) {
            return $this->volver(self::LISTADO, [$proyecto], $error);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', self::NOMBRES[$tipo].' eliminado.');
    }

    private function tipoValido(string $tipo): void
    {
        abort_unless(isset(PlanService::TIPOS[$tipo]), 404);
    }

    /**
     * El criterio de esa posición del plan del proyecto de la ruta, o 404.
     *
     * @return array<string, string>
     */
    private function criterio(Proyecto $proyecto, string $tipo, int $indice): array
    {
        $this->tipoValido($tipo);
        $plan = $this->planes->delProyecto($proyecto);
        $lista = $plan === null ? [] : $plan->{PlanService::TIPOS[$tipo]};
        abort_unless(isset($lista[$indice]), 404);

        return $lista[$indice];
    }
}
