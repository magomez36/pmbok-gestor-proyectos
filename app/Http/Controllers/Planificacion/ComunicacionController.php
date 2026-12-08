<?php

namespace App\Http\Controllers\Planificacion;

use App\Http\Requests\Planificacion\GuardarComunicacionRequest;
use App\Models\Comunicacion;
use App\Models\Proyecto;
use App\Services\Planificacion\ComunicacionesService;
use App\Services\Planificacion\EquipoService;
use App\Services\Planificacion\ReglasPlanificacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Plan de comunicaciones (spec 006, historia 7; FR-023; contracts/rutas-http.md → comunicaciones). */
class ComunicacionController extends ControladorPlanificacion
{
    private const LISTADO = 'planificacion.comunicaciones.index';

    public const SIN_INTERESADOS = 'Registra antes a los interesados del proyecto: son la audiencia de las comunicaciones.';

    public function __construct(
        ReglasPlanificacion $reglas,
        private readonly ComunicacionesService $comunicaciones,
        private readonly EquipoService $equipo,
    ) {
        parent::__construct($reglas);
    }

    public function index(Proyecto $proyecto): View
    {
        return view('planificacion.comunicaciones.index', [
            ...$this->vista($proyecto, ReglasPlanificacion::VIVO),
            'comunicaciones' => $this->comunicaciones->listar($proyecto),
            'audiencias' => $this->comunicaciones->audiencias($proyecto),
            'miembros' => $this->equipo->listar($proyecto)->pluck('nombre', 'id')->all(),
        ]);
    }

    public function create(Proyecto $proyecto): View|RedirectResponse
    {
        if (($redireccion = $this->sinPoderGestionar($proyecto, ReglasPlanificacion::VIVO, self::LISTADO)) !== null) {
            return $redireccion;
        }

        return $this->comunicaciones->audiencias($proyecto) === []
            ? $this->volver(self::LISTADO, [$proyecto], self::SIN_INTERESADOS)
            : $this->formulario($proyecto, null);
    }

    public function store(GuardarComunicacionRequest $request, Proyecto $proyecto): RedirectResponse
    {
        try {
            $this->comunicaciones->crear($proyecto, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', 'Comunicación registrada.');
    }

    public function edit(Proyecto $proyecto, string $comunicacion): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $comunicacion);

        return $this->sinPoderGestionar($proyecto, ReglasPlanificacion::VIVO, self::LISTADO) ?? $this->formulario($proyecto, $registro);
    }

    public function update(GuardarComunicacionRequest $request, Proyecto $proyecto, string $comunicacion): RedirectResponse
    {
        $registro = $this->delProyecto($proyecto, $comunicacion);

        try {
            $this->comunicaciones->actualizar($registro, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', 'Comunicación actualizada.');
    }

    public function destroy(Proyecto $proyecto, string $comunicacion): RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $comunicacion);

        try {
            $this->comunicaciones->eliminar($registro);
        } catch (ValidationException $error) {
            return $this->trasError($error, 'planificacion.comunicaciones.edit', [$proyecto, $registro->id]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', 'Comunicación eliminada.');
    }

    private function formulario(Proyecto $proyecto, ?Comunicacion $comunicacion): View
    {
        return view('planificacion.comunicaciones.formulario', [
            'proyecto' => $proyecto,
            'comunicacion' => $comunicacion,
            'audiencias' => $this->comunicaciones->audiencias($proyecto),
            'miembros' => $this->equipo->listar($proyecto)->pluck('nombre', 'id')->all(),
        ]);
    }

    /** La comunicación, solo si es del proyecto de la ruta: si no, 404 (aislamiento, FR-029). */
    private function delProyecto(Proyecto $proyecto, string $id): Comunicacion
    {
        return Comunicacion::query()->where('proyecto_id', $proyecto->id)->findOrFail($id);
    }
}
