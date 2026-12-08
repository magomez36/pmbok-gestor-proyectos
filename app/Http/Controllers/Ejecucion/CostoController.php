<?php

namespace App\Http\Controllers\Ejecucion;

use App\Http\Requests\Ejecucion\GuardarCostoRequest;
use App\Models\CostoReal;
use App\Models\Proyecto;
use App\Services\Ejecucion\CostosService;
use App\Services\Ejecucion\ReglasEjecucion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Costos reales (spec 007, historia 3; FR-013; contracts/rutas-http.md → costos). */
class CostoController extends ControladorEjecucion
{
    private const LISTADO = 'ejecucion.trabajo.index';

    public function __construct(ReglasEjecucion $reglas, private readonly CostosService $costos)
    {
        parent::__construct($reglas);
    }

    public function create(Proyecto $proyecto): View|RedirectResponse
    {
        return $this->sinPoderGestionar($proyecto, ReglasEjecucion::TRABAJO, self::LISTADO) ?? $this->formulario($proyecto, null);
    }

    public function store(GuardarCostoRequest $request, Proyecto $proyecto): RedirectResponse
    {
        try {
            $costo = $this->costos->registrar($proyecto, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', "Costo «{$costo->concepto}» registrado.");
    }

    public function edit(Proyecto $proyecto, string $costo): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $costo);

        return $this->sinPoderGestionar($proyecto, ReglasEjecucion::TRABAJO, self::LISTADO) ?? $this->formulario($proyecto, $registro);
    }

    public function update(GuardarCostoRequest $request, Proyecto $proyecto, string $costo): RedirectResponse
    {
        $registro = $this->delProyecto($proyecto, $costo);

        try {
            $this->costos->actualizar($registro, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', "Costo «{$registro->concepto}» actualizado.");
    }

    public function destroy(Proyecto $proyecto, string $costo): RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $costo);

        try {
            $this->costos->eliminar($registro);
        } catch (ValidationException $error) {
            return $this->volver(self::LISTADO, [$proyecto], $error);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', "Costo «{$registro->concepto}» eliminado.");
    }

    private function formulario(Proyecto $proyecto, ?CostoReal $costo): View
    {
        $tipos = TrabajoController::tipos(soloActivos: true);
        if ($costo !== null && ! isset($tipos[$costo->tipo])) {
            $tipos[$costo->tipo] = TrabajoController::tipos()[$costo->tipo] ?? $costo->tipo;
        }

        return view('ejecucion.trabajo.costo', [
            'proyecto' => $proyecto,
            'costo' => $costo,
            'tipos' => $tipos,
            'tareas' => TrabajoController::tareas($proyecto),
            'partidas' => TrabajoController::partidas($proyecto),
        ]);
    }

    /** El costo, solo si es del proyecto de la ruta: si no, 404 (FR-021). */
    private function delProyecto(Proyecto $proyecto, string $id): CostoReal
    {
        return CostoReal::query()->where('proyecto_id', $proyecto->id)->findOrFail($id);
    }
}
