<?php

namespace App\Http\Controllers\Planificacion;

use App\Models\Proyecto;
use App\Services\Planificacion\AprobacionPlanificacion;
use App\Services\Planificacion\ReglasPlanificacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Aprobación de la planificación y congelación de las líneas base (spec 006, historia 9; FR-025 a FR-027). */
class AprobacionController extends ControladorPlanificacion
{
    public function __construct(ReglasPlanificacion $reglas, private readonly AprobacionPlanificacion $aprobacion)
    {
        parent::__construct($reglas);
    }

    public function create(Proyecto $proyecto): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);

        if ($this->reglas->estaAprobada($proyecto)) {
            return redirect()->route('planificacion.resumen', $proyecto)->with('status', 'La planificación ya está aprobada.');
        }

        $comprobaciones = $this->aprobacion->comprobaciones($proyecto);

        return view('planificacion.aprobacion', [
            'proyecto' => $proyecto,
            'comprobaciones' => $comprobaciones,
            'puede' => collect($comprobaciones)->every(fn (array $comprobacion) => $comprobacion['cumple']),
        ]);
    }

    public function store(Proyecto $proyecto): RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);

        try {
            $this->aprobacion->aprobar($proyecto);
        } catch (ValidationException $error) {
            return $this->volver($this->reglas->estaAprobada($proyecto) ? 'planificacion.resumen' : 'planificacion.aprobacion.create', [$proyecto], $error);
        }

        return redirect()->route('planificacion.resumen', $proyecto)->with('status', 'Planificación aprobada: las líneas base de alcance, cronograma y costo quedan congeladas.');
    }
}
