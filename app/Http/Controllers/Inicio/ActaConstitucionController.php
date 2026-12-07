<?php

namespace App\Http\Controllers\Inicio;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inicio\GuardarActaRequest;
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
 * Acta de constitución: ficha, alta y edición en borrador (spec 004, historia 1; contracts/rutas-http.md →
 * "Acta de constitución"). La autorización es la regla de acceso por proyecto de la 002 (research D-06); las
 * reglas del ciclo de vida, las de ReglasInicio (D-07).
 */
class ActaConstitucionController extends Controller
{
    public const AVISO_YA_EXISTE = 'Este proyecto ya tiene un acta: estás editándola.';

    public function __construct(
        private readonly ActaConstitucionService $actas,
        private readonly ReglasInicio $reglas,
    ) {}

    public function show(Proyecto $proyecto): View
    {
        Gate::authorize('proyecto.ver', $proyecto);

        return view('inicio.acta.show', [
            'proyecto' => $proyecto,
            'acta' => self::actaDe($proyecto),
            'impedimento' => $this->reglas->impedimentoParaActa($proyecto),
        ]);
    }

    public function create(Proyecto $proyecto): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);

        if (($impedimento = $this->reglas->impedimentoParaActa($proyecto)) !== null) {
            return self::alActa($proyecto, $impedimento);
        }

        $acta = self::actaDe($proyecto);
        if ($acta !== null) {
            return $acta->estado === EstadoActa::Borrador
                ? redirect()->route('inicio.acta.edit', $proyecto)
                : redirect()->route('inicio.acta.show', $proyecto);
        }

        return view('inicio.acta.crear', ['proyecto' => $proyecto]);
    }

    public function store(GuardarActaRequest $request, Proyecto $proyecto): RedirectResponse
    {
        try {
            $this->actas->crear($proyecto, $request->datosValidados());
        } catch (ValidationException $error) {
            if ($error->errors() === ['acta' => [ActaConstitucionService::MENSAJE_YA_EXISTE]]) {
                return redirect()->route('inicio.acta.edit', $proyecto)->with('status', self::AVISO_YA_EXISTE);
            }

            return self::alActa($proyecto, $error);
        }

        return redirect()->route('inicio.acta.show', $proyecto)->with('status', 'Acta de constitución guardada como borrador.');
    }

    public function edit(Proyecto $proyecto): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);

        // Primero el impedimento del ciclo de vida; después, que el acta aprobada no se edita.
        $acta = self::actaDe($proyecto);
        $motivo = $this->reglas->impedimentoParaActa($proyecto)
            ?? ($acta !== null && $acta->estado !== EstadoActa::Borrador ? ActaConstitucionService::MENSAJE_APROBADA_NO_EDITABLE : null);

        if ($motivo !== null) {
            return self::alActa($proyecto, $motivo);
        }

        return $acta === null
            ? redirect()->route('inicio.acta.create', $proyecto)
            : view('inicio.acta.editar', ['proyecto' => $proyecto, 'acta' => $acta]);
    }

    public function update(GuardarActaRequest $request, Proyecto $proyecto): RedirectResponse
    {
        $acta = self::actaDe($proyecto);
        if ($acta === null) {
            return redirect()->route('inicio.acta.create', $proyecto);
        }

        try {
            $this->actas->actualizar($acta, $request->datosValidados());
        } catch (ValidationException $error) {
            return self::alActa($proyecto, $error);
        }

        return redirect()->route('inicio.acta.show', $proyecto)->with('status', 'Acta de constitución actualizada.');
    }

    public static function actaDe(Proyecto $proyecto): ?ActaConstitucion
    {
        return ActaConstitucion::query()->where('proyecto_id', $proyecto->id)->first();
    }

    /** A la ficha del acta con el motivo por el que no se pudo hacer la acción, en el campo `acta`. */
    public static function alActa(Proyecto $proyecto, string|ValidationException $motivo): RedirectResponse
    {
        $errores = is_string($motivo) ? ['acta' => $motivo] : $motivo->errors();

        return redirect()->route('inicio.acta.show', $proyecto)->withErrors($errores);
    }
}
