<?php

namespace App\Http\Controllers\Control;

use App\Http\Requests\Control\AnalizarCambioRequest;
use App\Models\Proyecto;
use App\Services\Control\CambiosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Análisis de impacto de una solicitud de cambio (spec 008, FR-007). */
class AnalisisCambioController extends ControlController
{
    public function edit(Proyecto $proyecto, string $cambio): View
    {
        $ficha = route('control.cambios.show', [$proyecto, $cambio]);
        $this->autorizarFormulario($proyecto, $ficha);
        $solicitud = $this->cambioDe($proyecto, $cambio);
        $this->impedir('cambio', $this->reglas->editarCambio($solicitud), $ficha);

        return view('control.cambios.analisis', ['proyecto' => $proyecto, 'solicitud' => $solicitud]);
    }

    public function update(AnalizarCambioRequest $request, Proyecto $proyecto, string $cambio, CambiosService $cambios): RedirectResponse
    {
        $cambios->analizar($this->cambioDe($proyecto, $cambio), $request->lineas(), $request->impacto());

        return redirect()->route('control.cambios.show', [$proyecto, $cambio])->with('status', 'Análisis guardado. Ya puedes registrar la decisión.');
    }
}
