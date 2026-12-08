<?php

namespace App\Http\Controllers\Control;

use App\Http\Requests\Control\GuardarCambioRequest;
use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Models\SolicitudCambio;
use App\Services\Control\CambiosService;
use App\Services\Control\ReglasControl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Registro y consulta de las solicitudes de cambio (spec 008, historia 2). */
class CambioController extends ControlController
{
    private const POR_PAGINA = 20;

    public function __construct(ReglasControl $reglas, private readonly CambiosService $cambios)
    {
        parent::__construct($reglas);
    }

    public function index(Proyecto $proyecto): View
    {
        Gate::authorize('proyecto.ver', $proyecto);

        return view('control.cambios.index', [
            'proyecto' => $proyecto,
            'solicitudes' => SolicitudCambio::query()->where('proyecto_id', $proyecto->id)->orderByDesc('solicitada_en')->orderByDesc('codigo')->paginate(self::POR_PAGINA),
            'sinLineasBase' => $this->reglas->lineasBase($proyecto),
            'gestiona' => $this->gestiona($proyecto),
        ]);
    }

    public function create(Proyecto $proyecto): View
    {
        $lista = route('control.cambios.index', $proyecto);
        $this->autorizarFormulario($proyecto, $lista);
        $this->impedir('cambio', $this->reglas->lineasBase($proyecto), $lista);

        return view('control.cambios.formulario', ['proyecto' => $proyecto, 'solicitud' => null]);
    }

    public function store(GuardarCambioRequest $request, Proyecto $proyecto): RedirectResponse
    {
        $solicitud = $this->cambios->registrar($proyecto, $request->datos());

        return redirect()->route('control.cambios.show', [$proyecto, $solicitud->id])->with('status', "Solicitud {$solicitud->codigo} registrada. El siguiente paso es analizar su impacto.");
    }

    public function show(Proyecto $proyecto, string $cambio): View
    {
        Gate::authorize('proyecto.ver', $proyecto);
        $solicitud = $this->cambioDe($proyecto, $cambio);
        $gestiona = $this->gestiona($proyecto);

        return view('control.cambios.show', [
            'proyecto' => $proyecto,
            'solicitud' => $solicitud,
            'versiones' => LineaBase::query()->where('proyecto_id', $proyecto->id)->where('solicitud_cambio_id', $solicitud->id)->orderBy('tipo')->get(),
            'puedeEditar' => $gestiona && $this->reglas->editarCambio($solicitud) === null,
            'puedeDecidir' => $gestiona && $this->reglas->decidirCambio($solicitud) === null,
        ]);
    }

    public function edit(Proyecto $proyecto, string $cambio): View
    {
        $ficha = route('control.cambios.show', [$proyecto, $cambio]);
        $this->autorizarFormulario($proyecto, $ficha);
        $solicitud = $this->cambioDe($proyecto, $cambio);
        $this->impedir('cambio', $this->reglas->editarCambio($solicitud), $ficha);

        return view('control.cambios.formulario', ['proyecto' => $proyecto, 'solicitud' => $solicitud]);
    }

    public function update(GuardarCambioRequest $request, Proyecto $proyecto, string $cambio): RedirectResponse
    {
        $this->cambios->editar($this->cambioDe($proyecto, $cambio), $request->datos());

        return redirect()->route('control.cambios.show', [$proyecto, $cambio])->with('status', 'Solicitud actualizada.');
    }
}
