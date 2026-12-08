<?php

namespace App\Http\Controllers\Cmi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cmi\GuardarValorCatalogoRequest;
use App\Models\Catalogo;
use App\Services\Cmi\CatalogosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Catálogos de valores que usan los proyectos (spec 010, historia 4). No hay borrado. */
class CatalogoController extends Controller
{
    public function __construct(private readonly CatalogosService $catalogos) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Catalogo::class);

        return view('cmi.catalogos.index', ['catalogos' => Catalogo::query()->orderBy('nombre')->get()]);
    }

    public function create(Catalogo $catalogo): View
    {
        Gate::authorize('update', $catalogo);

        return view('cmi.catalogos.formulario', ['catalogo' => $catalogo, 'valor' => null]);
    }

    public function store(GuardarValorCatalogoRequest $request, Catalogo $catalogo): RedirectResponse
    {
        $this->catalogos->crear($catalogo, $request->nombre());

        return $this->volver("Valor añadido a {$catalogo->nombre}.");
    }

    public function edit(Catalogo $catalogo, string $valor): View
    {
        Gate::authorize('update', $catalogo);
        $actual = collect($catalogo->valores)->firstWhere('clave', $valor);
        abort_if($actual === null, 404);

        return view('cmi.catalogos.formulario', ['catalogo' => $catalogo, 'valor' => $actual]);
    }

    public function update(GuardarValorCatalogoRequest $request, Catalogo $catalogo, string $valor): RedirectResponse
    {
        $this->catalogos->editar($catalogo, $valor, $request->nombre(), $request->activo());

        return $this->volver("Valor actualizado en {$catalogo->nombre}.");
    }

    private function volver(string $aviso): RedirectResponse
    {
        return redirect()->route('cmi.catalogos.index')->with('status', $aviso);
    }
}
