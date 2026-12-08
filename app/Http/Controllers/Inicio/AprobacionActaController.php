<?php

namespace App\Http\Controllers\Inicio;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inicio\AprobarActaRequest;
use App\Models\ActaConstitucion;
use App\Models\Enums\EstadoActa;
use App\Models\Proyecto;
use App\Services\Inicio\ActaConstitucionService;
use App\Services\Inicio\ReglasInicio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Aprobación del acta por el sponsor y retirada de la aprobación (spec 004, historia 2; FR-004 a FR-007;
 * contracts/rutas-http.md → "Acta de constitución"; research D-01, D-02).
 */
class AprobacionActaController extends Controller
{
    public const MENSAJE_SIN_ACTA = 'Todavía no hay acta de constitución: redáctala antes de registrar su aprobación.';

    public function __construct(
        private readonly ActaConstitucionService $actas,
        private readonly ReglasInicio $reglas,
    ) {}

    public function create(Proyecto $proyecto): View|RedirectResponse
    {
        $acta = $this->actaEn($proyecto, EstadoActa::Borrador, ActaConstitucionService::MENSAJE_YA_APROBADA);

        return $acta instanceof ActaConstitucion
            ? view('inicio.acta.aprobar', ['proyecto' => $proyecto, 'acta' => $acta])
            : $acta;
    }

    public function store(AprobarActaRequest $request, Proyecto $proyecto): RedirectResponse
    {
        $acta = ActaConstitucionController::actaDe($proyecto);
        if ($acta === null) {
            return ActaConstitucionController::alActa($proyecto, self::MENSAJE_SIN_ACTA);
        }

        try {
            $this->actas->aprobar($acta, $request->fechaAprobacion(), $request->comentario());
        } catch (ValidationException $error) {
            return ActaConstitucionController::alActa($proyecto, $error);
        }

        return redirect()->route('inicio.acta.show', $proyecto)
            ->with('status', 'Aprobación del sponsor registrada. El entregable del acta está completo.');
    }

    public function confirmarRetirada(Proyecto $proyecto): View|RedirectResponse
    {
        $acta = $this->actaEn($proyecto, EstadoActa::Aprobada, ActaConstitucionService::MENSAJE_NO_APROBADA);

        return $acta instanceof ActaConstitucion
            ? view('inicio.acta.confirmar-retirada', ['proyecto' => $proyecto, 'acta' => $acta])
            : $acta;
    }

    public function retirar(Proyecto $proyecto): RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);

        $acta = ActaConstitucionController::actaDe($proyecto);
        if ($acta === null) {
            return ActaConstitucionController::alActa($proyecto, self::MENSAJE_SIN_ACTA);
        }

        try {
            $this->actas->retirarAprobacion($acta);
        } catch (ValidationException $error) {
            return ActaConstitucionController::alActa($proyecto, $error);
        }

        return redirect()->route('inicio.acta.edit', $proyecto)->with('status', 'Aprobación retirada: el acta vuelve a borrador.');
    }

    /** El acta del proyecto si se puede gestionar y está en el estado esperado; si no, la redirección con el motivo. */
    private function actaEn(Proyecto $proyecto, EstadoActa $estado, string $mensajeOtroEstado): ActaConstitucion|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);

        if (($impedimento = $this->reglas->impedimentoParaActa($proyecto)) !== null) {
            return ActaConstitucionController::alActa($proyecto, $impedimento);
        }

        $acta = ActaConstitucionController::actaDe($proyecto);

        return match (true) {
            $acta === null => ActaConstitucionController::alActa($proyecto, self::MENSAJE_SIN_ACTA),
            $acta->estado !== $estado => ActaConstitucionController::alActa($proyecto, $mensajeOtroEstado),
            default => $acta,
        };
    }
}
