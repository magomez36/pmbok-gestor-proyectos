<?php

namespace App\Http\Controllers\Control;

use App\Http\Requests\Control\SeguimientoRiesgoRequest;
use App\Models\Proyecto;
use App\Models\Riesgo;
use App\Services\Control\ReglasControl;
use App\Services\Control\RiesgosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Seguimiento de los riesgos (spec 008, historia 4). */
class RiesgoController extends ControlController
{
    public function __construct(ReglasControl $reglas, private readonly RiesgosService $riesgos)
    {
        parent::__construct($reglas);
    }

    public function index(Proyecto $proyecto): View
    {
        Gate::authorize('proyecto.ver', $proyecto);

        return view('control.riesgos.index', ['proyecto' => $proyecto, 'riesgos' => $this->riesgos->listar($proyecto), 'gestiona' => $this->gestiona($proyecto)]);
    }

    public function create(Proyecto $proyecto, string $riesgo): View
    {
        $this->autorizarFormulario($proyecto, route('control.riesgos.index', $proyecto));

        return view('control.riesgos.seguimiento', ['proyecto' => $proyecto, 'riesgo' => $this->delProyecto($proyecto, $riesgo)]);
    }

    public function store(SeguimientoRiesgoRequest $request, Proyecto $proyecto, string $riesgo): RedirectResponse
    {
        $registro = $this->delProyecto($proyecto, $riesgo);
        $this->riesgos->registrarSeguimiento($registro, $request->estado(), $request->nota());

        return redirect()->route('control.riesgos.index', $proyecto)->with('status', "Seguimiento de {$registro->codigo} registrado.");
    }

    private function delProyecto(Proyecto $proyecto, string $id): Riesgo
    {
        return Riesgo::query()->where('proyecto_id', $proyecto->id)->findOrFail($id);
    }
}
