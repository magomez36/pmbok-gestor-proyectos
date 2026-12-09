<?php

namespace App\Http\Controllers\Cierre;

use App\Http\Requests\Cierre\RegistrarAceptacionRequest;
use App\Models\EntregableProyecto;
use App\Models\Proyecto;
use App\Services\Cierre\AceptacionFormal;
use App\Services\Cierre\CondicionesCierre;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Aceptación formal de los entregables (spec 009, historia 1; contracts/rutas-http.md). */
class AceptacionController extends ControladorCierre
{
    private const PANTALLA = 'cierre.aceptacion.show';

    public function show(Proyecto $proyecto, CondicionesCierre $condiciones): View
    {
        return view('cierre.aceptacion', [
            ...$this->vista($proyecto),
            'aceptacion' => $condiciones->aceptacion($proyecto),
            'registro' => EntregableProyecto::query()->where('proyecto_id', $proyecto->id)->where('clave', CondicionesCierre::ACEPTACION)->first(),
        ]);
    }

    public function store(RegistrarAceptacionRequest $request, Proyecto $proyecto, AceptacionFormal $aceptacion): RedirectResponse
    {
        $impedido = $this->sinPoderGestionar($proyecto, self::PANTALLA);

        try {
            if ($impedido === null) {
                $aceptacion->registrar($proyecto, $request->datos());
            }
        } catch (ValidationException $error) {
            return $this->trasError($error, self::PANTALLA, $proyecto);
        }

        return $impedido ?? redirect()->route(self::PANTALLA, $proyecto)->with('status', 'Aceptación formal registrada.');
    }
}
