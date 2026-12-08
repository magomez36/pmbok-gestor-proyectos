<?php

namespace App\Http\Controllers\Ejecucion;

use App\Http\Requests\Ejecucion\DecidirEntregableRequest;
use App\Http\Requests\Ejecucion\GuardarEntregableRequest;
use App\Models\ElementoAlcance;
use App\Models\EntregableProducto;
use App\Models\Enums\EstadoEntregableProducto;
use App\Models\Proyecto;
use App\Services\Ejecucion\EntregasService;
use App\Services\Ejecucion\ReglasEjecucion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Entregables presentados al cliente (spec 007, historia 5; FR-018 a FR-020; contracts/rutas-http.md → entregables). */
class EntregableController extends ControladorEjecucion
{
    private const LISTADO = 'ejecucion.entregables.index';

    public function __construct(ReglasEjecucion $reglas, private readonly EntregasService $entregas)
    {
        parent::__construct($reglas);
    }

    public function index(Proyecto $proyecto): View
    {
        return view('ejecucion.entregables.index', [
            ...$this->vista($proyecto, ReglasEjecucion::ENTREGA),
            'entregables' => $this->entregas->listar($proyecto),
            'elementos' => self::elementos($proyecto),
        ]);
    }

    public function create(Proyecto $proyecto): View|RedirectResponse
    {
        return $this->sinPoderGestionar($proyecto, ReglasEjecucion::ENTREGA, self::LISTADO) ?? $this->formulario($proyecto, null);
    }

    public function store(GuardarEntregableRequest $request, Proyecto $proyecto): RedirectResponse
    {
        try {
            $entregable = $this->entregas->crear($proyecto, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', "Entregable «{$entregable->nombre}» creado.");
    }

    public function edit(Proyecto $proyecto, string $entregable): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $entregable);

        if (($redireccion = $this->sinPoderGestionar($proyecto, ReglasEjecucion::ENTREGA, self::LISTADO)) !== null) {
            return $redireccion;
        }

        return EntregasService::enTrabajo($registro) ? $this->formulario($proyecto, $registro) : $this->volver(self::LISTADO, [$proyecto], EntregasService::MENSAJE_NO_EDITABLE);
    }

    public function update(GuardarEntregableRequest $request, Proyecto $proyecto, string $entregable): RedirectResponse
    {
        $registro = $this->delProyecto($proyecto, $entregable);

        try {
            $this->entregas->actualizar($registro, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->trasError($error, self::LISTADO, [$proyecto]);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', "Entregable «{$registro->nombre}» actualizado.");
    }

    public function destroy(Proyecto $proyecto, string $entregable): RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $entregable);

        try {
            $this->entregas->eliminar($registro);
        } catch (ValidationException $error) {
            return $this->volver(self::LISTADO, [$proyecto], $error);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', "Entregable «{$registro->nombre}» eliminado.");
    }

    public function presentar(Proyecto $proyecto, string $entregable): RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $entregable);

        try {
            $this->entregas->presentar($registro);
        } catch (ValidationException $error) {
            return $this->volver(self::LISTADO, [$proyecto], $error);
        }

        return redirect()->route(self::LISTADO, $proyecto)->with('status', "Entregable «{$registro->nombre}» presentado al cliente.");
    }

    public function decision(Proyecto $proyecto, string $entregable): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $entregable);

        if (($redireccion = $this->sinPoderGestionar($proyecto, ReglasEjecucion::ENTREGA, self::LISTADO)) !== null) {
            return $redireccion;
        }

        return $registro->estado === EstadoEntregableProducto::Presentado
            ? view('ejecucion.entregables.decision', ['proyecto' => $proyecto, 'entregable' => $registro])
            : $this->volver(self::LISTADO, [$proyecto], EntregasService::MENSAJE_NO_PRESENTADO);
    }

    public function decidir(DecidirEntregableRequest $request, Proyecto $proyecto, string $entregable): RedirectResponse
    {
        $registro = $this->delProyecto($proyecto, $entregable);

        try {
            $this->entregas->decidir($registro, $request->aceptado(), $request->decididoPor(), $request->motivo());
        } catch (ValidationException $error) {
            return array_key_exists('motivo', $error->errors())
                ? back()->withErrors($error->errors())->withInput()
                : $this->volver(self::LISTADO, [$proyecto], $error);
        }

        $resultado = $request->aceptado() ? 'aceptado por el cliente' : 'rechazado: vuelve a trabajo';

        return redirect()->route(self::LISTADO, $proyecto)->with('status', "Entregable «{$registro->nombre}» {$resultado}.");
    }

    /** @return array<string, string> id => código y nombre de los elementos del alcance */
    private static function elementos(Proyecto $proyecto): array
    {
        return ElementoAlcance::query()->where('proyecto_id', $proyecto->id)->orderBy('codigo')->get()
            ->mapWithKeys(fn (ElementoAlcance $elemento) => [$elemento->id => "{$elemento->codigo} {$elemento->nombre}"])->all();
    }

    private function formulario(Proyecto $proyecto, ?EntregableProducto $entregable): View
    {
        return view('ejecucion.entregables.formulario', [
            'proyecto' => $proyecto,
            'entregable' => $entregable,
            'elementos' => self::elementos($proyecto),
            'impedimentoEliminar' => $entregable === null ? null : $this->entregas->impedimentoParaEliminar($entregable),
        ]);
    }

    /** El entregable, solo si es del proyecto de la ruta: si no, 404 (FR-021). */
    private function delProyecto(Proyecto $proyecto, string $id): EntregableProducto
    {
        return EntregableProducto::query()->where('proyecto_id', $proyecto->id)->findOrFail($id);
    }
}
