<?php

namespace App\Http\Controllers\Ejecucion;

use App\Http\Requests\Ejecucion\GuardarHorasRequest;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Tarea;
use App\Services\Ejecucion\Horas;
use App\Services\Ejecucion\HorasService;
use App\Services\Ejecucion\ReglasEjecucion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Registro de horas (spec 007, historia 3; FR-011, FR-012; contracts/rutas-http.md → horas). */
class HorasController extends ControladorEjecucion
{
    private const LISTADO = 'ejecucion.trabajo.index';

    public const SIN_TAREAS = 'Crea antes las tareas en el tablero: las horas se registran contra una tarea.';

    public function __construct(ReglasEjecucion $reglas, private readonly HorasService $horas)
    {
        parent::__construct($reglas);
    }

    public function create(Proyecto $proyecto): View|RedirectResponse
    {
        if (($redireccion = $this->sinPoderGestionar($proyecto, ReglasEjecucion::TRABAJO, self::LISTADO)) !== null) {
            return $redireccion;
        }

        if (! Tarea::query()->where('proyecto_id', $proyecto->id)->exists()) {
            return $this->volver(self::LISTADO, [$proyecto], self::SIN_TAREAS);
        }

        return $this->formulario($proyecto, null);
    }

    public function store(GuardarHorasRequest $request, Proyecto $proyecto): RedirectResponse
    {
        try {
            $registro = $this->horas->registrar($proyecto, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', self::mensaje('Horas registradas', $registro));
    }

    public function edit(Proyecto $proyecto, string $registro): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $horas = $this->delProyecto($proyecto, $registro);

        return $this->sinPoderGestionar($proyecto, ReglasEjecucion::TRABAJO, self::LISTADO) ?? $this->formulario($proyecto, $horas);
    }

    public function update(GuardarHorasRequest $request, Proyecto $proyecto, string $registro): RedirectResponse
    {
        $horas = $this->delProyecto($proyecto, $registro);

        try {
            $this->horas->actualizar($horas, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', self::mensaje('Horas actualizadas', $horas));
    }

    public function destroy(Proyecto $proyecto, string $registro): RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $horas = $this->delProyecto($proyecto, $registro);

        try {
            $this->horas->eliminar($horas);
        } catch (ValidationException $error) {
            return $this->volver(self::LISTADO, [$proyecto], $error);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', self::mensaje('Horas eliminadas', $horas));
    }

    private static function mensaje(string $accion, RegistroHoras $registro): string
    {
        $miembro = MiembroEquipo::query()->find($registro->miembro_id)->nombre ?? 'un miembro';

        return "{$accion}: ".Horas::aTexto($registro->horas)." h de {$miembro}.";
    }

    private function formulario(Proyecto $proyecto, ?RegistroHoras $registro): View
    {
        return view('ejecucion.trabajo.horas', [
            'proyecto' => $proyecto,
            'registro' => $registro,
            'tareas' => TrabajoController::tareas($proyecto),
            'miembros' => TareaController::miembros($proyecto),
        ]);
    }

    /** El registro, solo si es del proyecto de la ruta: si no, 404 (FR-021). */
    private function delProyecto(Proyecto $proyecto, string $id): RegistroHoras
    {
        return RegistroHoras::query()->where('proyecto_id', $proyecto->id)->findOrFail($id);
    }
}
