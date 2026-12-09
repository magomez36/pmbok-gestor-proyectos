<?php

namespace App\Http\Controllers\Cierre;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cierre\FiltrarBibliotecaRequest;
use App\Models\Catalogo;
use App\Models\Enums\DominioDesempeno;
use App\Models\Enums\Fase;
use App\Services\Cierre\BibliotecaLecciones;
use App\Services\Control\ValoresDeCatalogo;
use Illuminate\View\View;

/** Biblioteca de lecciones aprendidas del portafolio (spec 009, historia 5; contracts/rutas-http.md → biblioteca). */
class BibliotecaController extends Controller
{
    public function __invoke(FiltrarBibliotecaRequest $request, BibliotecaLecciones $biblioteca): View
    {
        $filtros = $request->filtros();
        $lecciones = $biblioteca->buscar($filtros);

        return view('cierre.biblioteca', [
            'lecciones' => $lecciones,
            'proyectos' => $biblioteca->proyectos($lecciones),
            'filtros' => $filtros,
            'categorias' => ValoresDeCatalogo::todos(Catalogo::CATEGORIAS_LECCION),
            'fases' => collect(Fase::enOrden())->mapWithKeys(fn (Fase $f) => [$f->value => $f->etiqueta()])->all(),
            'dominios' => collect(DominioDesempeno::cases())->mapWithKeys(fn (DominioDesempeno $d) => [$d->value => $d->etiqueta()])->all(),
        ]);
    }
}
