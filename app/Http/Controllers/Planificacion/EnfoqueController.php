<?php

namespace App\Http\Controllers\Planificacion;

use App\Http\Requests\Planificacion\GuardarEnfoqueRequest;
use App\Models\Proyecto;
use App\Services\Planificacion\PlanService;
use App\Services\Planificacion\ReglasPlanificacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Enfoque de desarrollo (spec 006, historia 1; FR-004; contracts/rutas-http.md → enfoque). */
class EnfoqueController extends ControladorPlanificacion
{
    public function __construct(ReglasPlanificacion $reglas, private readonly PlanService $planes)
    {
        parent::__construct($reglas);
    }

    public function edit(Proyecto $proyecto): View
    {
        return view('planificacion.enfoque', [
            ...$this->vista($proyecto, ReglasPlanificacion::PLAN),
            'plan' => $this->planes->delProyecto($proyecto),
            'noEncajan' => $this->planes->elementosQueNoEncajan($proyecto),
        ]);
    }

    public function update(GuardarEnfoqueRequest $request, Proyecto $proyecto): RedirectResponse
    {
        try {
            $this->planes->guardarEnfoque($proyecto, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, 'planificacion.enfoque.edit', [$proyecto]);
        }

        return redirect()->route('planificacion.enfoque.edit', $proyecto)->with('status', 'Enfoque de desarrollo guardado.');
    }
}
