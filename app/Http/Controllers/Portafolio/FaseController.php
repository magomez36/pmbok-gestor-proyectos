<?php

namespace App\Http\Controllers\Portafolio;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portafolio\AvanzarFaseRequest;
use App\Http\Requests\Portafolio\RetrocederFaseRequest;
use App\Models\Proyecto;
use App\Services\Portafolio\Fases\MotorFases;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Paso de fase, cierre y retroceso que realiza el gerente asignado (spec 003, historia 3;
 * contracts/rutas-http.md → "Paso de fase"; research D-01, D-02, D-28).
 *
 * El cierre y el retroceso se confirman con x-ui.confirmacion: el formulario se envía por GET con
 * `revisar=1` a su propia página, que valida y muestra la confirmación; la confirmación envía los
 * datos revisados por POST (research D-28).
 */
class FaseController extends Controller
{
    public function __construct(private readonly MotorFases $motor) {}

    public function formularioAvance(Request $request, Proyecto $proyecto): View|RedirectResponse
    {
        Gate::authorize('cambiarFase', $proyecto);

        $impedimento = $this->motor->impedimentoParaAvanzar($proyecto);
        if ($impedimento !== null) {
            return $this->alDetalle($proyecto, $impedimento);
        }

        $esCierre = $proyecto->fase->siguiente() === null;

        if ($esCierre && $request->boolean('revisar')) {
            return $this->revisar($request, $proyecto, 'proyectos.fase.avanzar.formulario', [
                AvanzarFaseRequest::reglas(), AvanzarFaseRequest::mensajes(), AvanzarFaseRequest::atributos(),
            ], fn (array $datos) => view('portafolio.fases.confirmar-cierre', [
                'proyecto' => $proyecto,
                'datos' => $datos,
                'aprobacion' => AvanzarFaseRequest::aprobacionDe($datos),
            ]));
        }

        return view('portafolio.fases.avanzar', [
            'proyecto' => $proyecto,
            'estado' => $this->motor->estado($proyecto),
            'esCierre' => $esCierre,
        ]);
    }

    public function avanzar(AvanzarFaseRequest $request, Proyecto $proyecto): RedirectResponse
    {
        try {
            $proyecto = $this->motor->avanzar($proyecto, $request->fase(), $request->aprobacion());
        } catch (ValidationException $error) {
            return redirect()->route('proyectos.show', $proyecto)->withErrors($error->errors());
        }

        return redirect()->route('proyectos.show', $proyecto)
            ->with('status', $proyecto->estaCerrado() ? 'Proyecto cerrado.' : "El proyecto pasó a {$proyecto->fase->etiqueta()}.");
    }

    public function confirmarRetroceso(Request $request, Proyecto $proyecto): View|RedirectResponse
    {
        Gate::authorize('cambiarFase', $proyecto);

        $impedimento = $this->motor->impedimentoParaRetroceder($proyecto);
        if ($impedimento !== null) {
            return $this->alDetalle($proyecto, $impedimento);
        }

        if ($request->boolean('revisar')) {
            return $this->revisar($request, $proyecto, 'proyectos.fase.retroceder.confirmar', [
                RetrocederFaseRequest::reglas(), RetrocederFaseRequest::mensajes(), ['motivo' => 'motivo'],
            ], fn (array $datos) => view('portafolio.fases.confirmar-retroceso', ['proyecto' => $proyecto, 'datos' => $datos]));
        }

        return view('portafolio.fases.retroceder', ['proyecto' => $proyecto]);
    }

    public function retroceder(RetrocederFaseRequest $request, Proyecto $proyecto): RedirectResponse
    {
        try {
            $proyecto = $this->motor->retroceder($proyecto, $request->fase(), $request->motivo());
        } catch (ValidationException $error) {
            return redirect()->route('proyectos.show', $proyecto)->withErrors($error->errors());
        }

        return redirect()->route('proyectos.show', $proyecto)->with('status', "El proyecto volvió a {$proyecto->fase->etiqueta()}.");
    }

    /**
     * Revisión de un formulario enviado por GET con `revisar=1` (research D-28): si los datos no son
     * válidos, vuelve al formulario con los errores; si lo son, muestra la confirmación.
     *
     * @param  array{0: array<string, list<mixed>>, 1: array<string, string>, 2: array<string, string>}  $validacion  reglas, mensajes y atributos
     * @param  Closure(array<string, mixed>): View  $confirmacion
     */
    private function revisar(Request $request, Proyecto $proyecto, string $rutaFormulario, array $validacion, Closure $confirmacion): View|RedirectResponse
    {
        $datos = $request->except('revisar');
        $validador = Validator::make($datos, ...$validacion);

        if ($validador->fails()) {
            return redirect()->route($rutaFormulario, $proyecto)->withErrors($validador)->withInput($datos);
        }

        return $confirmacion($validador->validated());
    }

    private function alDetalle(Proyecto $proyecto, string $mensaje): RedirectResponse
    {
        return redirect()->route('proyectos.show', $proyecto)->withErrors(['fase' => $mensaje]);
    }
}
