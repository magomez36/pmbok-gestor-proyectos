<?php

namespace App\Http\Controllers\Control;

use App\Http\Requests\Control\GuardarLeccionRequest;
use App\Models\Catalogo;
use App\Models\LeccionAprendida;
use App\Models\Proyecto;
use App\Services\Control\LeccionesService;
use App\Services\Control\ReglasControl;
use App\Services\Control\ValoresDeCatalogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Lecciones aprendidas en curso (spec 008, historia 5). */
class LeccionController extends ControlController
{
    private const POR_PAGINA = 20;

    public function __construct(ReglasControl $reglas, private readonly LeccionesService $lecciones)
    {
        parent::__construct($reglas);
    }

    public function index(Proyecto $proyecto): View
    {
        Gate::authorize('proyecto.ver', $proyecto);

        return view('control.lecciones.index', [
            'proyecto' => $proyecto,
            'lecciones' => LeccionAprendida::query()->where('proyecto_id', $proyecto->id)->orderByDesc('registrada_en')->paginate(self::POR_PAGINA),
            'categorias' => ValoresDeCatalogo::todos(Catalogo::CATEGORIAS_LECCION),
            'gestiona' => $this->gestiona($proyecto),
        ]);
    }

    public function create(Proyecto $proyecto): View
    {
        $this->autorizarFormulario($proyecto, route('control.lecciones.index', $proyecto));

        return $this->formulario($proyecto, null);
    }

    public function store(GuardarLeccionRequest $request, Proyecto $proyecto): RedirectResponse
    {
        $this->lecciones->registrar($proyecto, $request->datos());

        return redirect()->route('control.lecciones.index', $proyecto)->with('status', 'Lección registrada.');
    }

    public function edit(Proyecto $proyecto, string $leccion): View
    {
        $lista = route('control.lecciones.index', $proyecto);
        $this->autorizarFormulario($proyecto, $lista);
        $registro = $this->delProyecto($proyecto, $leccion);
        $this->impedir('leccion', $this->reglas->editarLeccion($registro), $lista);

        return $this->formulario($proyecto, $registro);
    }

    public function update(GuardarLeccionRequest $request, Proyecto $proyecto, string $leccion): RedirectResponse
    {
        $this->lecciones->editar($this->delProyecto($proyecto, $leccion), $request->datos());

        return redirect()->route('control.lecciones.index', $proyecto)->with('status', 'Lección actualizada.');
    }

    private function formulario(Proyecto $proyecto, ?LeccionAprendida $leccion): View
    {
        $categorias = ValoresDeCatalogo::activos(Catalogo::CATEGORIAS_LECCION);
        if ($leccion !== null) {
            // La categoría que ya tiene sigue siendo una opción aunque esté desactivada.
            $categorias += array_intersect_key(ValoresDeCatalogo::todos(Catalogo::CATEGORIAS_LECCION), [$leccion->categoria => true]);
        }

        return view('control.lecciones.formulario', ['proyecto' => $proyecto, 'leccion' => $leccion, 'categorias' => $categorias]);
    }

    private function delProyecto(Proyecto $proyecto, string $id): LeccionAprendida
    {
        return LeccionAprendida::query()->where('proyecto_id', $proyecto->id)->findOrFail($id);
    }
}
