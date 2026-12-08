<?php

namespace App\Http\Controllers\Ejecucion;

use App\Http\Requests\Ejecucion\MarcarHitoRequest;
use App\Models\Actividad;
use App\Models\Proyecto;
use App\Services\Ejecucion\AvanceActividades;
use App\Services\Ejecucion\ReglasEjecucion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Avance del cronograma e hitos cumplidos (spec 007, historia 2; FR-008, FR-009; contracts/rutas-http.md → hitos). */
class HitoController extends ControladorEjecucion
{
    private const LISTADO = 'ejecucion.hitos.index';

    public function __construct(ReglasEjecucion $reglas, private readonly AvanceActividades $avance)
    {
        parent::__construct($reglas);
    }

    public function index(Proyecto $proyecto): View
    {
        return view('ejecucion.hitos.index', [
            ...$this->vista($proyecto, ReglasEjecucion::TRABAJO),
            'actividades' => Actividad::query()->where('proyecto_id', $proyecto->id)->where('es_hito', '!=', true)
                ->orderBy('inicio_planificado')->orderBy('orden')->get(),
            'hitos' => $this->avance->hitos($proyecto),
        ]);
    }

    public function edit(Proyecto $proyecto, string $actividad): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $hito = $this->hito($proyecto, $actividad);

        return $this->sinPoderGestionar($proyecto, ReglasEjecucion::TRABAJO, self::LISTADO)
            ?? view('ejecucion.hitos.formulario', ['proyecto' => $proyecto, 'hito' => $hito]);
    }

    public function update(MarcarHitoRequest $request, Proyecto $proyecto, string $actividad): RedirectResponse
    {
        $hito = $this->hito($proyecto, $actividad);

        try {
            $this->avance->marcarHito($hito, $request->fecha());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        $estado = $hito->hito_cumplido_en === null ? 'pendiente' : 'cumplido';

        return redirect()->route(self::LISTADO, $proyecto)->with('status', "Hito «{$hito->nombre}» {$estado}.");
    }

    /** El hito, solo si es un hito del proyecto de la ruta: si no, 404 (FR-021). */
    private function hito(Proyecto $proyecto, string $id): Actividad
    {
        return Actividad::query()->where('proyecto_id', $proyecto->id)->where('es_hito', true)->findOrFail($id);
    }
}
