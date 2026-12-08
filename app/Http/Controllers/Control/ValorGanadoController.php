<?php

namespace App\Http\Controllers\Control;

use App\Contracts\Indicadores\ServicioIndicadores;
use App\Http\Requests\Control\FechaCorteRequest;
use App\Models\IndicadorKpi;
use App\Models\Proyecto;
use App\Services\Control\Indicadores\SemaforoIndicador;
use App\Services\Control\MedicionesService;
use App\Services\Control\ReglasControl;
use App\Support\Fechas;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Valor ganado en una fecha de corte y sus mediciones guardadas (spec 008, historia 1). */
class ValorGanadoController extends ControlController
{
    public function __construct(ReglasControl $reglas, private readonly MedicionesService $mediciones)
    {
        parent::__construct($reglas);
    }

    public function show(FechaCorteRequest $request, Proyecto $proyecto, ServicioIndicadores $indicadores): View
    {
        $corte = $request->corte();
        $vg = $indicadores->valorGanado($proyecto, $corte);
        $catalogo = IndicadorKpi::query()->whereIn('clave', ['cpi', 'spi'])->get()->keyBy('clave');
        $color = fn (string $clave, ?float $valor) => $catalogo->has($clave) ? SemaforoIndicador::color($catalogo[$clave], $valor) : null;

        return view('control.valor-ganado', [
            'proyecto' => $proyecto,
            'corte' => $corte,
            'esHoy' => $corte->toDateString() === Fechas::ahora()->toDateString(),
            'sinLineasBase' => $this->reglas->lineasBase($proyecto),
            'vg' => $vg,
            'colores' => ['cpi' => $color('cpi', $vg->cpi), 'spi' => $color('spi', $vg->spi)],
            'historial' => $this->mediciones->historial($proyecto),
            'gestiona' => $this->gestiona($proyecto),
        ]);
    }

    public function store(FechaCorteRequest $request, Proyecto $proyecto): RedirectResponse
    {
        $corte = $request->corte();
        $this->mediciones->guardar($proyecto, $corte);

        return redirect()->route('control.valor-ganado.show', [$proyecto, 'corte' => $corte->toDateString()])->with('status', 'Medición guardada.');
    }
}
