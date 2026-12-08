<?php

namespace App\Http\Controllers\Ejecucion;

use App\Http\Requests\Ejecucion\CambiarEstadoIncidenteRequest;
use App\Http\Requests\Ejecucion\GuardarIncidenteRequest;
use App\Models\Incidente;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Services\Ejecucion\IncidentesService;
use App\Services\Ejecucion\ReglasEjecucion;
use App\Services\Ejecucion\ResumenEjecucion;
use App\Services\Ejecucion\TareasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Registro de incidentes (spec 007, historia 4; FR-015 a FR-017; contracts/rutas-http.md → incidentes). */
class IncidenteController extends ControladorEjecucion
{
    private const LISTADO = 'ejecucion.incidentes.index';

    public const SIN_EQUIPO = 'Registra antes al equipo del proyecto: cada incidente necesita un responsable.';

    public function __construct(
        ReglasEjecucion $reglas,
        private readonly IncidentesService $incidentes,
        private readonly ResumenEjecucion $resumen,
    ) {
        parent::__construct($reglas);
    }

    public function index(Proyecto $proyecto): View
    {
        return view('ejecucion.incidentes.index', [
            ...$this->vista($proyecto, ReglasEjecucion::ENTREGA),
            'incidentes' => $this->incidentes->listar($proyecto),
            'cifras' => $this->resumen->cifras($proyecto),
            'miembros' => TareaController::miembros($proyecto),
            'tareas' => TrabajoController::tareas($proyecto),
        ]);
    }

    public function create(Proyecto $proyecto): View|RedirectResponse
    {
        if (($redireccion = $this->sinPoderGestionar($proyecto, ReglasEjecucion::ENTREGA, self::LISTADO)) !== null) {
            return $redireccion;
        }

        if (! MiembroEquipo::query()->where('proyecto_id', $proyecto->id)->exists()) {
            return $this->volver(self::LISTADO, [$proyecto], self::SIN_EQUIPO);
        }

        return $this->formulario($proyecto, null);
    }

    public function store(GuardarIncidenteRequest $request, Proyecto $proyecto): RedirectResponse
    {
        try {
            $incidente = $this->incidentes->registrar($proyecto, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', "Incidente {$incidente->codigo} registrado.");
    }

    public function edit(Proyecto $proyecto, string $incidente): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $incidente);

        return $this->sinPoderGestionar($proyecto, ReglasEjecucion::ENTREGA, self::LISTADO) ?? $this->formulario($proyecto, $registro);
    }

    public function update(GuardarIncidenteRequest $request, Proyecto $proyecto, string $incidente): RedirectResponse
    {
        $registro = $this->delProyecto($proyecto, $incidente);

        try {
            $this->incidentes->actualizar($registro, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', "Incidente {$registro->codigo} actualizado.");
    }

    public function estado(CambiarEstadoIncidenteRequest $request, Proyecto $proyecto, string $incidente): RedirectResponse
    {
        $registro = $this->delProyecto($proyecto, $incidente);

        try {
            $this->incidentes->cambiarEstado($registro, $request->estado(), $request->resolucion());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', "Incidente {$registro->codigo}: {$registro->estado->etiqueta()}.");
    }

    private function formulario(Proyecto $proyecto, ?Incidente $incidente): View
    {
        $activos = TareasService::miembrosActivos($proyecto);
        $miembros = array_filter(TareaController::miembros($proyecto), fn (string $id) => in_array($id, $activos, true) || $id === $incidente?->responsable_miembro_id, ARRAY_FILTER_USE_KEY);

        return view('ejecucion.incidentes.formulario', [
            'proyecto' => $proyecto,
            'incidente' => $incidente,
            'miembros' => $miembros,
            'tareas' => TrabajoController::tareas($proyecto),
            'siguientes' => $incidente === null ? [] : IncidentesService::siguientes($incidente->estado),
        ]);
    }

    /** El incidente, solo si es del proyecto de la ruta: si no, 404 (FR-021). */
    private function delProyecto(Proyecto $proyecto, string $id): Incidente
    {
        return Incidente::query()->where('proyecto_id', $proyecto->id)->findOrFail($id);
    }
}
