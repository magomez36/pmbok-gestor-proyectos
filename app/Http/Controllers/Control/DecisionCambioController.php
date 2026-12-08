<?php

namespace App\Http\Controllers\Control;

use App\Http\Requests\Control\AprobarCambioRequest;
use App\Http\Requests\Control\RechazarCambioRequest;
use App\Models\Catalogo;
use App\Models\Enums\TipoLineaBase;
use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Models\SolicitudCambio;
use App\Services\Control\AplicacionCambio;
use App\Services\Control\CambiosService;
use App\Services\Control\ReglasControl;
use App\Services\Control\ValoresDeCatalogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Decisión sobre una solicitud de cambio (spec 008, FR-008, FR-009; research D-01, D-03). */
class DecisionCambioController extends ControlController
{
    public function __construct(ReglasControl $reglas, private readonly CambiosService $cambios)
    {
        parent::__construct($reglas);
    }

    public function aprobacion(Proyecto $proyecto, string $cambio, AplicacionCambio $aplicacion): View
    {
        $solicitud = $this->porDecidir($proyecto, $cambio);
        $alcance = LineaBase::query()->where('proyecto_id', $proyecto->id)->where('tipo', TipoLineaBase::Alcance->value)->where('vigente', true)->first();

        return view('control.cambios.aprobar', [
            'proyecto' => $proyecto,
            'solicitud' => $solicitud,
            'lineas' => AplicacionCambio::lineasQueCambian($solicitud),
            'actividades' => $aplicacion->sinTerminar($proyecto->id),
            'elementos' => array_column(array_map(fn (array $e) => [$e['id'], "{$e['codigo']} · {$e['nombre']}"], $alcance->contenido['elementos'] ?? []), 1, 0),
            'categorias' => ValoresDeCatalogo::activos(Catalogo::CATEGORIAS_PRESUPUESTO),
        ]);
    }

    public function aprobar(AprobarCambioRequest $request, Proyecto $proyecto, string $cambio): RedirectResponse
    {
        $this->cambios->aprobar($this->cambioDe($proyecto, $cambio), $request->datos());

        return redirect()->route('control.cambios.show', [$proyecto, $cambio])->with('status', 'Cambio aprobado: las líneas base afectadas tienen una versión nueva.');
    }

    public function rechazo(Proyecto $proyecto, string $cambio): View
    {
        return view('control.cambios.rechazar', ['proyecto' => $proyecto, 'solicitud' => $this->porDecidir($proyecto, $cambio)]);
    }

    public function rechazar(RechazarCambioRequest $request, Proyecto $proyecto, string $cambio): RedirectResponse
    {
        $this->cambios->rechazar($this->cambioDe($proyecto, $cambio), $request->comentario());

        return redirect()->route('control.cambios.show', [$proyecto, $cambio])->with('status', 'Cambio rechazado: las líneas base no cambian.');
    }

    private function porDecidir(Proyecto $proyecto, string $cambio): SolicitudCambio
    {
        $ficha = route('control.cambios.show', [$proyecto, $cambio]);
        $this->autorizarFormulario($proyecto, $ficha);
        $solicitud = $this->cambioDe($proyecto, $cambio);
        $this->impedir('cambio', $this->reglas->decidirCambio($solicitud), $ficha);

        return $solicitud;
    }
}
