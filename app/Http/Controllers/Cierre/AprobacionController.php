<?php

namespace App\Http\Controllers\Cierre;

use App\Http\Requests\Cierre\AprobarCierreRequest;
use App\Http\Requests\Portafolio\AvanzarFaseRequest;
use App\Models\Proyecto;
use App\Services\Cierre\CierreProyecto;
use App\Services\Cierre\ReglasCierre;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Aprobación del cierre (spec 009, historia 4; contracts/rutas-http.md → aprobación). Como en la 003 (research D-28 de la
 * 003), el formulario se envía por GET con `revisar=1`, que valida y muestra la confirmación; la confirmación envía los
 * datos revisados por POST.
 */
class AprobacionController extends ControladorCierre
{
    private const PANTALLA = 'cierre.aprobacion.show';

    public function __construct(ReglasCierre $reglas, private readonly CierreProyecto $cierre)
    {
        parent::__construct($reglas);
    }

    public function show(Request $request, Proyecto $proyecto): View|RedirectResponse
    {
        if ($request->boolean('revisar')) {
            return $this->revisar($request, $proyecto);
        }

        $pendientes = $proyecto->estaCerrado() ? null : $this->cierre->pendientes($proyecto);

        return view('cierre.aprobacion', [
            ...$this->vista($proyecto),
            'pendientes' => $pendientes,
            'transicion' => collect($proyecto->transiciones)->last(fn (array $t) => $t['tipo'] === 'cierre'),
        ]);
    }

    public function store(AprobarCierreRequest $request, Proyecto $proyecto): RedirectResponse
    {
        $impedido = $this->sinPoderGestionar($proyecto, self::PANTALLA);

        try {
            if ($impedido === null) {
                $this->cierre->cerrar($proyecto, $request->aprobacion());
            }
        } catch (ValidationException $error) {
            return $this->trasError($error, self::PANTALLA, $proyecto);
        }

        return $impedido ?? redirect()->route('cierre.resumen', $proyecto)->with('status', 'Proyecto cerrado.');
    }

    private function revisar(Request $request, Proyecto $proyecto): View|RedirectResponse
    {
        $impedido = $this->sinPoderGestionar($proyecto, self::PANTALLA);
        $pendientes = $impedido === null ? $this->cierre->pendientes($proyecto) : null;
        $impedido ??= $pendientes === null ? null : $this->volver(self::PANTALLA, $proyecto, $pendientes);
        $datos = $request->except('revisar');
        $validador = Validator::make($datos, AprobarCierreRequest::reglas(), AvanzarFaseRequest::mensajes(), AvanzarFaseRequest::atributos());

        if ($impedido === null && $validador->fails()) {
            $impedido = redirect()->route(self::PANTALLA, $proyecto)->withErrors($validador)->withInput($datos);
        }

        return $impedido ?? view('cierre.confirmar', [
            'proyecto' => $proyecto,
            'datos' => $validador->validated(),
            'aprobacion' => AvanzarFaseRequest::aprobacionDe($validador->validated()),
        ]);
    }
}
