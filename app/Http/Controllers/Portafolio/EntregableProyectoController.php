<?php

namespace App\Http\Controllers\Portafolio;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portafolio\ComentarioEntregableRequest;
use App\Models\DefinicionEntregable;
use App\Models\Proyecto;
use App\Services\Portafolio\Fases\EntregablesDeFase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * El gerente asignado completa y reabre los entregables manuales (spec 003, historia 5, FR-015;
 * contracts/rutas-http.md → "Paso de fase"; research D-29: una página por acción con su comentario).
 */
class EntregableProyectoController extends Controller
{
    public function __construct(private readonly EntregablesDeFase $entregables) {}

    public function formularioCompletar(Proyecto $proyecto, string $clave): View|RedirectResponse
    {
        return $this->formulario($proyecto, $clave, completar: true);
    }

    public function formularioReabrir(Proyecto $proyecto, string $clave): View|RedirectResponse
    {
        return $this->formulario($proyecto, $clave, completar: false);
    }

    public function completar(ComentarioEntregableRequest $request, Proyecto $proyecto, string $clave): RedirectResponse
    {
        return $this->aplicar($proyecto, fn () => $this->entregables->completarManual($proyecto, $clave, $request->comentario()), 'Entregable completado.');
    }

    public function reabrir(ComentarioEntregableRequest $request, Proyecto $proyecto, string $clave): RedirectResponse
    {
        return $this->aplicar($proyecto, fn () => $this->entregables->reabrirManual($proyecto, $clave, $request->comentario()), 'Entregable reabierto.');
    }

    private function formulario(Proyecto $proyecto, string $clave, bool $completar): View|RedirectResponse
    {
        Gate::authorize('gestionarEntregables', $proyecto);

        $impedimento = $this->entregables->impedimentoManual($proyecto, $clave, $completar);
        if ($impedimento !== null) {
            return redirect()->route('proyectos.show', $proyecto)->withErrors(['entregable' => $impedimento]);
        }

        return view('portafolio.entregables.marcar', [
            'proyecto' => $proyecto,
            'definicion' => DefinicionEntregable::query()->where('clave', $clave)->firstOrFail(),
            'completar' => $completar,
        ]);
    }

    private function aplicar(Proyecto $proyecto, callable $accion, string $aviso): RedirectResponse
    {
        try {
            $accion();
        } catch (ValidationException $error) {
            return redirect()->route('proyectos.show', $proyecto)->withErrors($error->errors());
        }

        return redirect()->route('proyectos.show', $proyecto)->with('status', $aviso);
    }
}
