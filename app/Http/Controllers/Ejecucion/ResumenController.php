<?php

namespace App\Http\Controllers\Ejecucion;

use App\Models\Proyecto;
use App\Services\Ejecucion\ReglasEjecucion;
use App\Services\Ejecucion\ResumenEjecucion;
use Illuminate\View\View;

/** Resumen de la ejecución: entregables de la fase y cifras clave (spec 007, historia 6; FR-023). */
class ResumenController extends ControladorEjecucion
{
    public function __construct(ReglasEjecucion $reglas, private readonly ResumenEjecucion $resumen)
    {
        parent::__construct($reglas);
    }

    public function __invoke(Proyecto $proyecto): View
    {
        return view('ejecucion.resumen', [
            ...$this->vista($proyecto, ReglasEjecucion::ENTREGA),
            'entregables' => $this->resumen->entregables($proyecto),
            'trabajo' => $this->resumen->trabajo($proyecto),
            'cifras' => $this->resumen->cifras($proyecto),
        ]);
    }
}
