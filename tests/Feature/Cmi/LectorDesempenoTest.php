<?php

use App\Contracts\Indicadores\ServicioIndicadores;
use App\Models\MedicionKpi;
use App\Models\Proyecto;
use App\Services\Cmi\LectorDesempeno;
use App\Support\Fechas;
use Tests\Dobles\Indicadores\CasosConocidos;
use Tests\Dobles\Indicadores\ServicioIndicadoresDePrueba;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 005, FR-004: origen del CPI y del SPI (research D-03, D-13).

/** Guarda una medición de un índice con su fecha de corte. */
function medir(Proyecto $proyecto, string $indicador, float $valor, string $corte): void
{
    MedicionKpi::factory()->for($proyecto)->indicador($indicador, $valor)->create(['fecha_corte' => $corte]);
}

it('toma la última medición guardada de cada índice mientras no exista el servicio', function () {
    unset($this->app[ServicioIndicadores::class]); // también cuando la 008 ya lo registre
    $proyecto = Proyecto::factory()->create();
    medir($proyecto, 'cpi', 0.82, '2026-11-30');
    medir($proyecto, 'cpi', 0.99, '2026-10-31');
    medir($proyecto, 'spi', 0.93, '2026-10-31');
    medir($proyecto, 'satisfaccion_sponsor', 4.0, '2026-12-01');

    $desempeno = app(LectorDesempeno::class)->de([$proyecto])[$proyecto->id];

    expect($desempeno->cpi)->toBe(0.82)
        ->and($desempeno->spi)->toBe(0.93)
        ->and(Fechas::formatear($desempeno->fechaCorte, 'fecha'))->toBe('30/11/2026');
});

it('no mezcla proyectos y deja sin datos al que no tiene mediciones', function () {
    unset($this->app[ServicioIndicadores::class]); // también cuando la 008 ya lo registre
    [$medido, $soloCosto, $sinDatos] = Proyecto::factory()->count(3)->create();
    medir($medido, 'cpi', 1.01, '2026-11-30');
    medir($medido, 'spi', 1.0, '2026-11-30');
    medir($soloCosto, 'cpi', 0.9, '2026-11-30');

    $resultado = app(LectorDesempeno::class)->de([$medido, $soloCosto, $sinDatos]);

    expect([$resultado[$medido->id]->cpi, $resultado[$medido->id]->spi])->toBe([1.01, 1.0])
        ->and([$resultado[$soloCosto->id]->cpi, $resultado[$soloCosto->id]->spi])->toBe([0.9, null])
        ->and([$resultado[$sinDatos->id]->cpi, $resultado[$sinDatos->id]->spi, $resultado[$sinDatos->id]->fechaCorte])->toBe([null, null, null]);
});

it('usa el servicio de indicadores a la fecha de hoy cuando está registrado', function () {
    $this->travelTo('2026-12-08 02:30:00'); // 07/12 a las 21:30 en Ecuador
    [$sobrecosto, $enPlan] = Proyecto::factory()->count(2)->create();
    medir($sobrecosto, 'cpi', 1.5, '2026-12-07');
    $doble = (new ServicioIndicadoresDePrueba)->fijar($sobrecosto, CasosConocidos::sobrecosto($sobrecosto->id));
    $this->app->instance(ServicioIndicadores::class, $doble);

    $resultado = app(LectorDesempeno::class)->de([$sobrecosto, $enPlan]);

    expect([$resultado[$sobrecosto->id]->cpi, $resultado[$sobrecosto->id]->spi])->toBe([0.8, 0.9])
        ->and($resultado[$enPlan->id]->cpi)->toBe(1.04)
        ->and(Fechas::formatear($resultado[$enPlan->id]->fechaCorte, 'fecha'))->toBe('07/12/2026')
        ->and($doble->llamadas())->toBe([['metodo' => 'kpisDePortafolio', 'proyectoId' => null, 'fechaCorte' => '2026-12-07']]);
});

it('no consulta nada sin proyectos', function () {
    expect(app(LectorDesempeno::class)->de([]))->toBe([]);
});
