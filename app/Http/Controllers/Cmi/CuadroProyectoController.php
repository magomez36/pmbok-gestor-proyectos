<?php

namespace App\Http\Controllers\Cmi;

use App\Http\Controllers\Controller;
use App\Models\Proyecto;
use App\Services\Cmi\CuadroDeMando;
use App\Services\Cmi\PerspectivasProyecto;
use App\Services\Portafolio\Fases\MotorFases;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Cuadro de mando de un proyecto (spec 005, historia 1; spec 010, historia 1). */
class CuadroProyectoController extends Controller
{
    public function __invoke(Proyecto $proyecto, CuadroDeMando $cuadro, PerspectivasProyecto $perspectivas, MotorFases $motor): View
    {
        Gate::authorize('view', $proyecto);
        $ficha = $cuadro->deProyecto($proyecto);

        return view('cmi.proyecto', [
            'proyecto' => $proyecto->load('gerente'),
            'ficha' => $ficha,
            'perspectivas' => $perspectivas->de($proyecto, $ficha->desempeno),
            'registraSatisfaccion' => Gate::allows('proyecto.gestionar', $proyecto) && ! $proyecto->estaCerrado(),
            'entregables' => $motor->estado($proyecto)->entregables,
        ]);
    }
}
