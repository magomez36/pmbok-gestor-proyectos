<?php

namespace App\Http\Controllers\Ejecucion;

use App\Http\Requests\Ejecucion\GuardarTareaRequest;
use App\Http\Requests\Ejecucion\MoverTareaRequest;
use App\Models\Actividad;
use App\Models\ElementoAlcance;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Services\Ejecucion\ReglasEjecucion;
use App\Services\Ejecucion\TareasService;
use App\Services\Planificacion\EntregablesPlanificacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Tablero Kanban de tareas (spec 007, historia 1; FR-004 a FR-007, FR-010; contracts/rutas-http.md → tareas). */
class TareaController extends ControladorEjecucion
{
    private const TABLERO = 'ejecucion.tareas.index';

    public function __construct(ReglasEjecucion $reglas, private readonly TareasService $tareas)
    {
        parent::__construct($reglas);
    }

    public function index(Proyecto $proyecto): View
    {
        return view('ejecucion.tareas.index', [
            ...$this->vista($proyecto, ReglasEjecucion::TRABAJO),
            'columnas' => $this->tareas->tablero($proyecto),
            'actividades' => Actividad::query()->where('proyecto_id', $proyecto->id)->get()->pluck('nombre', 'id')->all(),
            'miembros' => self::miembros($proyecto),
        ]);
    }

    public function create(Proyecto $proyecto): View|RedirectResponse
    {
        return $this->sinPoderGestionar($proyecto, ReglasEjecucion::TRABAJO, self::TABLERO) ?? $this->formulario($proyecto, null);
    }

    public function store(GuardarTareaRequest $request, Proyecto $proyecto): RedirectResponse
    {
        try {
            $tarea = $this->tareas->crear($proyecto, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::TABLERO, [$proyecto]);
        }

        return redirect()->route(self::TABLERO, $proyecto)->with('status', "Tarea «{$tarea->titulo}» creada.");
    }

    public function generar(Proyecto $proyecto): RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);

        try {
            $creadas = $this->tareas->generarDesdeCronograma($proyecto);
        } catch (ValidationException $error) {
            return $this->volver(self::TABLERO, [$proyecto], $error);
        }

        $mensaje = $creadas === 0
            ? 'Todas las actividades del cronograma ya tienen tareas.'
            : EntregablesPlanificacion::plural($creadas, 'tarea creada', 'tareas creadas').' desde el cronograma.';

        return redirect()->route(self::TABLERO, $proyecto)->with('status', $mensaje);
    }

    public function edit(Proyecto $proyecto, string $tarea): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $tarea);

        return $this->sinPoderGestionar($proyecto, ReglasEjecucion::TRABAJO, self::TABLERO) ?? $this->formulario($proyecto, $registro);
    }

    public function update(GuardarTareaRequest $request, Proyecto $proyecto, string $tarea): RedirectResponse
    {
        $registro = $this->delProyecto($proyecto, $tarea);

        try {
            $this->tareas->actualizar($registro, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::TABLERO, [$proyecto]);
        }

        return redirect()->route(self::TABLERO, $proyecto)->with('status', "Tarea «{$registro->titulo}» actualizada.");
    }

    public function mover(MoverTareaRequest $request, Proyecto $proyecto, string $tarea): RedirectResponse
    {
        $registro = $this->delProyecto($proyecto, $tarea);

        try {
            $this->tareas->mover($registro, $request->estado());
        } catch (ValidationException $error) {
            return $this->volver(self::TABLERO, [$proyecto], $error);
        }

        return redirect()->to(route(self::TABLERO, $proyecto).'#tarea-'.$registro->id)
            ->with('status', "Tarea «{$registro->titulo}» movida a {$registro->estado->etiqueta()}.");
    }

    public function destroy(Proyecto $proyecto, string $tarea): RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $tarea);

        try {
            $this->tareas->eliminar($registro);
        } catch (ValidationException $error) {
            return $this->trasError($error, 'ejecucion.tareas.edit', [$proyecto, $registro->id]);
        }

        return redirect()->route(self::TABLERO, $proyecto)->with('status', "Tarea «{$registro->titulo}» eliminada.");
    }

    /** @return array<string, string> id => nombre de todos los miembros del proyecto (también los dados de baja, para mostrar) */
    public static function miembros(Proyecto $proyecto): array
    {
        return MiembroEquipo::query()->where('proyecto_id', $proyecto->id)->orderBy('nombre')->get()->pluck('nombre', 'id')->all();
    }

    private function formulario(Proyecto $proyecto, ?Tarea $tarea): View
    {
        $activos = TareasService::miembrosActivos($proyecto);
        $miembros = array_filter(self::miembros($proyecto), fn (string $id) => in_array($id, $activos, true) || $id === $tarea?->responsable_miembro_id, ARRAY_FILTER_USE_KEY);

        return view('ejecucion.tareas.formulario', [
            'proyecto' => $proyecto,
            'tarea' => $tarea,
            'actividades' => Actividad::query()->where('proyecto_id', $proyecto->id)->where('es_hito', '!=', true)
                ->orderBy('inicio_planificado')->orderBy('orden')->get()->pluck('nombre', 'id')->all(),
            'elementos' => ElementoAlcance::query()->where('proyecto_id', $proyecto->id)->orderBy('codigo')->get()
                ->mapWithKeys(fn (ElementoAlcance $elemento) => [$elemento->id => "{$elemento->codigo} {$elemento->nombre}"])->all(),
            'miembros' => $miembros,
            'impedimentoEliminar' => $tarea === null ? null : $this->tareas->impedimentoParaEliminar($tarea),
        ]);
    }

    /** La tarea, solo si es del proyecto de la ruta: si no, 404 (aislamiento, FR-021). */
    private function delProyecto(Proyecto $proyecto, string $id): Tarea
    {
        return Tarea::query()->where('proyecto_id', $proyecto->id)->findOrFail($id);
    }
}
