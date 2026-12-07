<?php

namespace App\Http\Controllers\Control;

use App\Models\Catalogo;
use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Services\Control\ValoresDeCatalogo;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Historial de versiones de las líneas base, solo lectura (spec 008, historia 3). */
class LineaBaseController extends ControlController
{
    public function index(Proyecto $proyecto): View
    {
        Gate::authorize('proyecto.ver', $proyecto);

        return view('control.lineas-base.index', [
            'proyecto' => $proyecto,
            'versiones' => LineaBase::query()->where('proyecto_id', $proyecto->id)->with('solicitudCambio')->orderBy('tipo')->orderByDesc('version')->get(),
        ]);
    }

    public function show(Proyecto $proyecto, string $linea): View
    {
        Gate::authorize('proyecto.ver', $proyecto);

        return view('control.lineas-base.show', [
            'proyecto' => $proyecto,
            'linea' => LineaBase::query()->where('proyecto_id', $proyecto->id)->findOrFail($linea),
            'categorias' => ValoresDeCatalogo::todos(Catalogo::CATEGORIAS_PRESUPUESTO),
        ]);
    }
}
