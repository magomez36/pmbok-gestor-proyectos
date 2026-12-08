<?php

namespace App\Http\Controllers\Cmi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cmi\GuardarIndicadorRequest;
use App\Models\IndicadorKpi;
use App\Services\Cmi\IndicadoresService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Metas y umbrales de los indicadores (spec 010, historia 3). */
class IndicadorController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', IndicadorKpi::class);

        return view('cmi.indicadores.index', ['indicadores' => IndicadorKpi::query()->orderBy('orden')->get()]);
    }

    public function edit(IndicadorKpi $indicador): View
    {
        Gate::authorize('update', $indicador);

        return view('cmi.indicadores.editar', ['indicador' => $indicador, 'limites' => GuardarIndicadorRequest::limites($indicador)]);
    }

    public function update(GuardarIndicadorRequest $request, IndicadorKpi $indicador, IndicadoresService $indicadores): RedirectResponse
    {
        $indicadores->actualizar($indicador, $request->datos());

        return redirect()->route('cmi.indicadores.index')->with('status', "Indicador actualizado: {$indicador->nombre}.");
    }
}
