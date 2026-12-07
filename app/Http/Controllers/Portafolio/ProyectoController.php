<?php

namespace App\Http\Controllers\Portafolio;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portafolio\ActualizarProyectoRequest;
use App\Http\Requests\Portafolio\CrearProyectoRequest;
use App\Http\Requests\Portafolio\FiltrarProyectosRequest;
use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Portafolio\EnlacesDelProyecto;
use App\Services\Portafolio\Fases\MotorFases;
use App\Services\Portafolio\GestionProyectosService;
use App\Services\Portafolio\ResumenPortafolio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Alta, detalle y edición de proyectos (spec 003, historia 1; contracts/rutas-http.md → "Portafolio"). */
class ProyectoController extends Controller
{
    public function __construct(
        private readonly GestionProyectosService $gestion,
        private readonly MotorFases $motor,
        private readonly ResumenPortafolio $resumen,
        private readonly EnlacesDelProyecto $enlaces,
    ) {}

    public function index(FiltrarProyectosRequest $request): View
    {
        $usuario = $request->user();
        assert($usuario instanceof User);
        $filtros = $request->filtros();
        $proyectos = $this->gestion->listar($usuario, $filtros);

        return view('portafolio.proyectos.index', [
            'proyectos' => $proyectos,
            'filtros' => $filtros,
            'hayFiltros' => $filtros !== [],
            'obligatorios' => $this->resumen->obligatoriosDe($proyectos->items()),
            'fases' => collect(Fase::enOrden())->mapWithKeys(fn (Fase $f) => [$f->value => $f->etiqueta()])->all(),
            'estados' => collect(EstadoProyecto::cases())->mapWithKeys(fn (EstadoProyecto $e) => [$e->value => $e->etiqueta()])->all(),
            'gerentes' => $usuario->esSuperadmin() ? $this->gestion->gerentesParaFiltrar() : [],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Proyecto::class);

        return view('portafolio.proyectos.crear', ['gerentes' => $this->gestion->gerentesDisponibles()]);
    }

    public function store(CrearProyectoRequest $request): RedirectResponse
    {
        $proyecto = $this->gestion->crear($request->datos());

        return redirect()->route('proyectos.show', $proyecto)
            ->with('status', "Proyecto creado en la fase Inicio y asignado a {$proyecto->gerente?->name}.");
    }

    public function show(Proyecto $proyecto): View
    {
        Gate::authorize('view', $proyecto);

        return view('portafolio.proyectos.detalle', [
            'proyecto' => $proyecto->load('gerente'),
            'estado' => $this->motor->estado($proyecto),
            'accesos' => $this->enlaces->para($proyecto),
        ]);
    }

    public function edit(Proyecto $proyecto): View
    {
        Gate::authorize('administrar', $proyecto);

        $gerentes = $this->gestion->gerentesDisponibles();
        $actual = $proyecto->gerente;

        // El gerente actual desactivado sigue siendo una opción (se puede mantener), marcado como tal.
        if ($actual !== null && ! array_key_exists($proyecto->gerente_id, $gerentes)) {
            $gerentes = [$proyecto->gerente_id => "{$actual->name} (desactivado)", ...$gerentes];
        }

        return view('portafolio.proyectos.editar', [
            'proyecto' => $proyecto,
            'gerentes' => $gerentes,
            'gerenteDesactivado' => $actual !== null && ! $actual->activo ? $actual : null,
            'estados' => [EstadoProyecto::EnCurso, EstadoProyecto::EnPausa],
        ]);
    }

    public function update(ActualizarProyectoRequest $request, Proyecto $proyecto): RedirectResponse
    {
        $this->gestion->actualizar($proyecto, $request->datosDeEdicion());

        return redirect()->route('proyectos.show', $proyecto)->with('status', 'Proyecto actualizado.');
    }
}
