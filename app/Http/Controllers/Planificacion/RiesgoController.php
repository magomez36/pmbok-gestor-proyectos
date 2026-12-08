<?php

namespace App\Http\Controllers\Planificacion;

use App\Http\Requests\Planificacion\GuardarRiesgoRequest;
use App\Models\Catalogo;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\Riesgo;
use App\Services\Planificacion\EquipoService;
use App\Services\Planificacion\ReglasPlanificacion;
use App\Services\Planificacion\RiesgosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Registro de riesgos (spec 006, historia 6; FR-020 a FR-022; contracts/rutas-http.md → riesgos). */
class RiesgoController extends ControladorPlanificacion
{
    private const LISTADO = 'planificacion.riesgos.index';

    public const SIN_EQUIPO = 'Registra antes al equipo del proyecto: cada riesgo necesita un responsable.';

    public function __construct(
        ReglasPlanificacion $reglas,
        private readonly RiesgosService $riesgos,
        private readonly EquipoService $equipo,
    ) {
        parent::__construct($reglas);
    }

    public function index(Proyecto $proyecto): View
    {
        return view('planificacion.riesgos.index', [
            ...$this->vista($proyecto, ReglasPlanificacion::VIVO),
            'riesgos' => $this->riesgos->listar($proyecto),
            'niveles' => $this->riesgos->porNivel($proyecto),
            'tipos' => self::tipos(),
            'miembros' => $this->equipo->listar($proyecto)->pluck('nombre', 'id')->all(),
        ]);
    }

    public function create(Proyecto $proyecto): View|RedirectResponse
    {
        if (($redireccion = $this->sinPoderGestionar($proyecto, ReglasPlanificacion::VIVO, self::LISTADO)) !== null) {
            return $redireccion;
        }

        if (! MiembroEquipo::query()->where('proyecto_id', $proyecto->id)->exists()) {
            return $this->volver(self::LISTADO, [$proyecto], self::SIN_EQUIPO);
        }

        return $this->formulario($proyecto, null);
    }

    public function store(GuardarRiesgoRequest $request, Proyecto $proyecto): RedirectResponse
    {
        try {
            $riesgo = $this->riesgos->crear($proyecto, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', "Riesgo {$riesgo->codigo} registrado.");
    }

    public function edit(Proyecto $proyecto, string $riesgo): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $riesgo);

        return $this->sinPoderGestionar($proyecto, ReglasPlanificacion::VIVO, self::LISTADO) ?? $this->formulario($proyecto, $registro);
    }

    public function update(GuardarRiesgoRequest $request, Proyecto $proyecto, string $riesgo): RedirectResponse
    {
        $registro = $this->delProyecto($proyecto, $riesgo);

        try {
            $this->riesgos->actualizar($registro, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', "Riesgo {$registro->codigo} actualizado.");
    }

    public function destroy(Proyecto $proyecto, string $riesgo): RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $riesgo);

        try {
            $this->riesgos->eliminar($registro);
        } catch (ValidationException $error) {
            return $this->trasError($error, 'planificacion.riesgos.edit', [$proyecto, $registro->id]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', "Riesgo {$registro->codigo} eliminado.");
    }

    /** @return array<string, string> clave => nombre del catálogo de tipos de riesgo (también los inactivos, para mostrar) */
    public static function tipos(bool $soloActivos = false): array
    {
        $catalogo = Catalogo::query()->where('tipo', Catalogo::TIPOS_RIESGO)->first();

        return collect($catalogo->valores ?? [])->filter(fn (array $valor) => ! $soloActivos || $valor['activo'])
            ->mapWithKeys(fn (array $valor) => [$valor['clave'] => $valor['nombre']])->all();
    }

    private function formulario(Proyecto $proyecto, ?Riesgo $riesgo): View
    {
        return view('planificacion.riesgos.formulario', [
            'proyecto' => $proyecto,
            'riesgo' => $riesgo,
            'tipos' => self::tipos(soloActivos: true),
            'miembros' => $this->equipo->listar($proyecto)->pluck('nombre', 'id')->all(),
            'impedimentoEliminar' => $riesgo === null ? null : $this->riesgos->impedimentoParaEliminar($riesgo),
        ]);
    }

    /** El riesgo, solo si es del proyecto de la ruta: si no, 404 (aislamiento, FR-029). */
    private function delProyecto(Proyecto $proyecto, string $id): Riesgo
    {
        return Riesgo::query()->where('proyecto_id', $proyecto->id)->findOrFail($id);
    }
}
