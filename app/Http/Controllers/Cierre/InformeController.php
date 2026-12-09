<?php

namespace App\Http\Controllers\Cierre;

use App\Http\Requests\Cierre\GuardarInformeRequest;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Services\Cierre\InformeService;
use App\Services\Cierre\ReglasCierre;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Informe final frente a las líneas base (spec 009, historia 2; contracts/rutas-http.md → informe). */
class InformeController extends ControladorCierre
{
    private const PANTALLA = 'cierre.informe.show';

    public function __construct(ReglasCierre $reglas, private readonly InformeService $informes)
    {
        parent::__construct($reglas);
    }

    public function show(Proyecto $proyecto): View
    {
        $informe = $this->informes->de($proyecto);

        return view('cierre.informe.show', [
            ...$this->vista($proyecto),
            'informe' => $informe,
            'comparacion' => $this->informes->comparacionVisible($proyecto, $informe),
        ]);
    }

    public function edit(Proyecto $proyecto): View|RedirectResponse
    {
        $informe = $this->informes->de($proyecto);
        $impedido = $this->sinPoderGestionar($proyecto, self::PANTALLA)
            ?? ($informe?->aprobado_en === null ? null : $this->volver(self::PANTALLA, $proyecto, InformeService::MENSAJE_APROBADO));

        return $impedido ?? view('cierre.informe.formulario', [
            'proyecto' => $proyecto,
            'informe' => $informe,
            'comentarios' => InformeService::comentariosDe($informe),
            'cumplidos' => InformeService::cumplidosDe($informe),
            'criterios' => PlanProyecto::query()->where('proyecto_id', $proyecto->id)->value('criterios_calidad') ?? [],
        ]);
    }

    public function update(GuardarInformeRequest $request, Proyecto $proyecto): RedirectResponse
    {
        return $this->ejecutar($proyecto, fn () => $this->informes->guardar($proyecto, $request->datos()), 'Informe final guardado.');
    }

    public function aprobar(Proyecto $proyecto): RedirectResponse
    {
        return $this->ejecutar($proyecto, fn () => $this->informes->aprobar($proyecto), 'Informe final aprobado.');
    }

    public function reabrir(Proyecto $proyecto): RedirectResponse
    {
        return $this->ejecutar($proyecto, fn () => $this->informes->reabrir($proyecto), 'Informe final reabierto: ya se puede corregir.');
    }

    private function ejecutar(Proyecto $proyecto, Closure $accion, string $mensaje): RedirectResponse
    {
        $impedido = $this->sinPoderGestionar($proyecto, self::PANTALLA);

        try {
            $impedido ?? $accion();
        } catch (ValidationException $error) {
            return $this->trasError($error, self::PANTALLA, $proyecto);
        }

        return $impedido ?? redirect()->route(self::PANTALLA, $proyecto)->with('status', $mensaje);
    }
}
