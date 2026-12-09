<?php

namespace App\Http\Controllers\Cierre;

use App\Models\EntregableProyecto;
use App\Models\Proyecto;
use App\Services\Cierre\CondicionesCierre;
use App\Services\Cierre\LeccionesCierre;
use App\Services\Control\ValoresDeCatalogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Lecciones aprendidas del proyecto y su consolidación (spec 009, historia 3; contracts/rutas-http.md → lecciones). */
class LeccionesController extends ControladorCierre
{
    private const PANTALLA = 'cierre.lecciones.index';

    public function index(Proyecto $proyecto, LeccionesCierre $lecciones): View
    {
        $grupos = $lecciones->porFase($proyecto);

        return view('cierre.lecciones', [
            ...$this->vista($proyecto),
            'grupos' => $grupos,
            'total' => array_sum(array_map(fn (array $g) => $g['lecciones']->count(), $grupos)),
            'sinConsolidar' => array_sum(array_map(fn (array $g) => $g['lecciones']->where('consolidada', false)->count(), $grupos)),
            'categorias' => ValoresDeCatalogo::todos('categorias_leccion'),
            'registro' => EntregableProyecto::query()->where('proyecto_id', $proyecto->id)->where('clave', CondicionesCierre::LECCIONES)->first(),
        ]);
    }

    public function consolidar(Proyecto $proyecto, LeccionesCierre $lecciones): RedirectResponse
    {
        $impedido = $this->sinPoderGestionar($proyecto, self::PANTALLA);

        try {
            if ($impedido === null) {
                $lecciones->consolidar($proyecto);
            }
        } catch (ValidationException $error) {
            return $this->trasError($error, self::PANTALLA, $proyecto);
        }

        return $impedido ?? redirect()->route(self::PANTALLA, $proyecto)->with('status', 'Lecciones aprendidas consolidadas.');
    }
}
