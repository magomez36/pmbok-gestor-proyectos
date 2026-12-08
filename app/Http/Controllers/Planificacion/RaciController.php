<?php

namespace App\Http\Controllers\Planificacion;

use App\Http\Requests\Planificacion\GuardarRaciRequest;
use App\Models\ElementoAlcance;
use App\Models\Proyecto;
use App\Services\Planificacion\RaciService;
use App\Services\Planificacion\ReglasPlanificacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Matriz RACI (spec 006, historia 5; FR-018, FR-019; contracts/rutas-http.md → raci). */
class RaciController extends ControladorPlanificacion
{
    private const LISTADO = 'planificacion.raci.index';

    public function __construct(ReglasPlanificacion $reglas, private readonly RaciService $raci)
    {
        parent::__construct($reglas);
    }

    public function index(Proyecto $proyecto): View
    {
        return view('planificacion.raci.index', [...$this->vista($proyecto, ReglasPlanificacion::VIVO), ...$this->raci->matriz($proyecto)]);
    }

    public function edit(Proyecto $proyecto, string $elemento): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $fila = $this->delProyecto($proyecto, $elemento);

        if (($redireccion = $this->sinPoderGestionar($proyecto, ReglasPlanificacion::VIVO, self::LISTADO)) !== null) {
            return $redireccion;
        }

        $matriz = $this->raci->matriz($proyecto);
        $actual = collect($matriz['filas'])->first(fn (array $f) => $f['elemento']->id === $fila->id);

        return view('planificacion.raci.formulario', ['proyecto' => $proyecto, 'elemento' => $fila, 'miembros' => $matriz['miembros'], 'roles' => $actual['roles'] ?? []]);
    }

    public function update(GuardarRaciRequest $request, Proyecto $proyecto, string $elemento): RedirectResponse
    {
        $fila = $this->delProyecto($proyecto, $elemento);

        try {
            $this->raci->guardar($fila, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', 'Roles RACI guardados.');
    }

    /** El elemento de primer nivel, solo si es del proyecto de la ruta: si no, 404 (aislamiento, FR-029). */
    private function delProyecto(Proyecto $proyecto, string $id): ElementoAlcance
    {
        return ElementoAlcance::query()->where('proyecto_id', $proyecto->id)->whereNull('padre_id')->findOrFail($id);
    }
}
