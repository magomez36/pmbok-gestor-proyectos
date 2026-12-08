<?php

namespace App\Http\Controllers\Planificacion;

use App\Models\Proyecto;
use App\Services\Planificacion\ReglasPlanificacion;
use App\Services\Planificacion\ResumenPlanificacion;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Resumen de la planificación: entregables de la fase, aprobación y accesos (spec 006, FR-031; historia 10). */
class ResumenController extends ControladorPlanificacion
{
    public function __construct(ReglasPlanificacion $reglas, private readonly ResumenPlanificacion $resumen)
    {
        parent::__construct($reglas);
    }

    public function __invoke(Proyecto $proyecto): View
    {
        $vista = $this->vista($proyecto, ReglasPlanificacion::PLAN);

        return view('planificacion.resumen', [...$vista, 'resumen' => $this->resumen->para($proyecto, Gate::allows('proyecto.gestionar', $proyecto))]);
    }
}
