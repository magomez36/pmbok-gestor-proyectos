<?php

namespace App\Http\Controllers\Cierre;

use App\Models\Proyecto;
use App\Services\Cierre\ResumenCierre;
use Illuminate\View\View;

/** Resumen del cierre de un proyecto (spec 009, historia 6; FR-019; contracts/rutas-http.md → resumen). */
class ResumenController extends ControladorCierre
{
    public function __invoke(Proyecto $proyecto, ResumenCierre $resumen): View
    {
        return view('cierre.resumen', [
            ...$this->vista($proyecto),
            'entregables' => $resumen->entregables($proyecto),
            'transicion' => collect($proyecto->transiciones)->last(fn (array $t) => $t['tipo'] === 'cierre'),
        ]);
    }
}
