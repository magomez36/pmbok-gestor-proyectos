<?php

namespace App\Http\Controllers\Portafolio;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portafolio\GuardarDefinicionEntregableRequest;
use App\Models\DefinicionEntregable;
use App\Models\Enums\DominioDesempeno;
use App\Models\Enums\Fase;
use App\Services\Portafolio\CatalogoEntregablesService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Configuración de los entregables de cada fase por el Superadmin (spec 003, historia 5, FR-014;
 * contracts/rutas-http.md → "Configuración de entregables por fase"). No hay borrado.
 */
class DefinicionEntregableController extends Controller
{
    public function __construct(private readonly CatalogoEntregablesService $catalogo) {}

    public function index(): View
    {
        Gate::authorize('viewAny', DefinicionEntregable::class);

        return view('portafolio.entregables.index', ['porFase' => $this->catalogo->porFase()]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', DefinicionEntregable::class);

        return view('portafolio.entregables.crear', [
            'fase' => Fase::tryFrom($request->string('fase')->value()),
            ...self::opciones(),
        ]);
    }

    public function store(GuardarDefinicionEntregableRequest $request): RedirectResponse
    {
        /** @var array{fase: string, nombre: string, descripcion: string, dominios: list<string>, obligatorio: bool, orden: int|null} $datos */
        $datos = $request->datos();
        $definicion = $this->catalogo->crear($datos);

        return redirect()->route('entregables.index')->with('status', "Entregable creado en la fase {$definicion->fase->etiqueta()}.");
    }

    public function edit(DefinicionEntregable $definicion): View
    {
        Gate::authorize('update', $definicion);

        return view('portafolio.entregables.editar', ['definicion' => $definicion, ...self::opciones()]);
    }

    public function update(GuardarDefinicionEntregableRequest $request, DefinicionEntregable $definicion): RedirectResponse
    {
        $this->catalogo->actualizar($definicion, $request->datos());

        return redirect()->route('entregables.index')->with('status', 'Entregable actualizado.');
    }

    /** @return array{fases: array<string, string>, dominios: array<string, string>} */
    private static function opciones(): array
    {
        return [
            'fases' => collect(Fase::enOrden())->mapWithKeys(fn (Fase $f) => [$f->value => $f->etiqueta()])->all(),
            'dominios' => collect(DominioDesempeno::cases())->mapWithKeys(fn (DominioDesempeno $d) => [$d->value => $d->etiqueta()])->all(),
        ];
    }
}
