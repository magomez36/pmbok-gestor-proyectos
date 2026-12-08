<?php

namespace App\Http\Controllers\Planificacion;

use App\Http\Requests\Planificacion\GuardarMiembroRequest;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Services\Planificacion\EquipoService;
use App\Services\Planificacion\ReglasPlanificacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Equipo del proyecto (spec 006, historia 1; FR-005, FR-006; contracts/rutas-http.md → equipo). */
class EquipoController extends ControladorPlanificacion
{
    private const LISTADO = 'planificacion.equipo.index';

    public function __construct(ReglasPlanificacion $reglas, private readonly EquipoService $equipo)
    {
        parent::__construct($reglas);
    }

    public function index(Proyecto $proyecto): View
    {
        return view('planificacion.equipo.index', [...$this->vista($proyecto, ReglasPlanificacion::VIVO), 'miembros' => $this->equipo->listar($proyecto)]);
    }

    public function create(Proyecto $proyecto): View|RedirectResponse
    {
        return $this->sinPoderGestionar($proyecto, ReglasPlanificacion::VIVO, self::LISTADO)
            ?? view('planificacion.equipo.formulario', ['proyecto' => $proyecto, 'miembro' => null, 'impedimentoEliminar' => null]);
    }

    public function store(GuardarMiembroRequest $request, Proyecto $proyecto): RedirectResponse
    {
        try {
            $this->equipo->crear($proyecto, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', 'Miembro del equipo registrado.');
    }

    public function edit(Proyecto $proyecto, string $miembro): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $miembro);

        return $this->sinPoderGestionar($proyecto, ReglasPlanificacion::VIVO, self::LISTADO)
            ?? view('planificacion.equipo.formulario', ['proyecto' => $proyecto, 'miembro' => $registro, 'impedimentoEliminar' => $this->equipo->impedimentoParaEliminar($registro)]);
    }

    public function update(GuardarMiembroRequest $request, Proyecto $proyecto, string $miembro): RedirectResponse
    {
        $registro = $this->delProyecto($proyecto, $miembro);

        try {
            $this->equipo->actualizar($registro, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', 'Miembro del equipo actualizado.');
    }

    public function destroy(Proyecto $proyecto, string $miembro): RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $miembro);

        try {
            $this->equipo->eliminar($registro);
        } catch (ValidationException $error) {
            return $this->volver('planificacion.equipo.edit', [$proyecto, $registro->id], $error);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', 'Miembro del equipo eliminado.');
    }

    /** El miembro, solo si es del proyecto de la ruta: si no, 404 (aislamiento, FR-029). */
    private function delProyecto(Proyecto $proyecto, string $id): MiembroEquipo
    {
        return MiembroEquipo::query()->where('proyecto_id', $proyecto->id)->findOrFail($id);
    }
}
