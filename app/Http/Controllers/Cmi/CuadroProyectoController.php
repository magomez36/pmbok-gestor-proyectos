<?php

namespace App\Http\Controllers\Cmi;

use App\Http\Controllers\Controller;
use App\Models\Proyecto;
use App\Services\Cmi\CuadroDeMando;
use App\Services\Portafolio\Fases\MotorFases;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Cuadro de mando de un proyecto (spec 005, historia 1; contracts/rutas-http.md). */
class CuadroProyectoController extends Controller
{
    public function __invoke(Proyecto $proyecto, CuadroDeMando $cuadro, MotorFases $motor): View
    {
        Gate::authorize('view', $proyecto);

        return view('cmi.proyecto', [
            'proyecto' => $proyecto->load('gerente'),
            'ficha' => $cuadro->deProyecto($proyecto),
            'entregables' => $motor->estado($proyecto)->entregables,
        ]);
    }
}
