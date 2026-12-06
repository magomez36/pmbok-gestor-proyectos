<?php

use App\Contracts\Indicadores\KpisPortafolio;
use App\Contracts\Indicadores\KpisProyecto;
use App\Contracts\Indicadores\ServicioIndicadores;
use App\Contracts\Indicadores\ValorGanado;
use App\Models\Proyecto;
use App\Services\Portafolio\Fases\CatalogoInicial;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Container\BindingResolutionException;
use Tests\Dobles\Indicadores\CasosConocidos;
use Tests\Dobles\Indicadores\ServicioIndicadoresDePrueba;

// Spec 003, historia 7: contrato del servicio de valor ganado y KPIs y su doble (contracts/indicadores.md;
// research D-16, D-17; FR-031). El doble no puede contradecir las fórmulas que implementará la 008.

/** Proyecto en memoria: el doble solo usa su id. */
function proyectoEnMemoria(string $id): Proyecto
{
    $proyecto = new Proyecto;
    $proyecto->id = $id;

    return $proyecto;
}

function saludPorUmbrales(?float $cpi, ?float $spi): string
{
    $peor = min($cpi ?? 1.0, $spi ?? 1.0);

    return match (true) {
        $peor >= 0.95 => 'verde',
        $peor >= 0.85 => 'amarillo',
        default => 'rojo',
    };
}

dataset('casos conocidos', [
    'en plan' => ['enPlan', 5_000_000, 5_000_000, 4_800_000, 1.0417, 1.0, 9_600_000, 'verde'],
    'sobrecosto' => ['sobrecosto', 5_000_000, 4_500_000, 5_625_000, 0.8, 0.9, 12_500_000, 'rojo'],
    'retrasado' => ['retrasado', 5_000_000, 4_500_000, 4_500_000, 1.0, 0.9, 10_000_000, 'amarillo'],
]);

it('calcula a mano cada caso conocido con las fórmulas estándar del valor ganado', function (string $caso, int $pv, int $ev, int $ac, float $cpi, float $spi, int $eac, string $salud) {
    $corte = CarbonImmutable::parse('2026-12-01');
    $vg = CasosConocidos::{$caso}('p1', $corte)->valorGanado;

    expect($vg)->toBeInstanceOf(ValorGanado::class)
        ->and($vg->fechaCorte->toDateString())->toBe('2026-12-01')
        ->and($vg->bac)->toBe(10_000_000)
        ->and([$vg->pv, $vg->ev, $vg->ac])->toBe([$pv, $ev, $ac])
        ->and($vg->cv)->toBe($vg->ev - $vg->ac)
        ->and($vg->sv)->toBe($vg->ev - $vg->pv)
        ->and($vg->cpi)->toEqualWithDelta($vg->ev / $vg->ac, 0.00001)
        ->and($vg->spi)->toEqualWithDelta($vg->ev / $vg->pv, 0.00001)
        ->and(round($vg->cpi, 4))->toBe($cpi)
        ->and(round($vg->spi, 4))->toBe($spi)
        ->and($vg->eac)->toBe((int) round($vg->bac / $vg->cpi))
        ->and($vg->eac)->toBe($eac)
        ->and($vg->etc)->toBe($vg->eac - $vg->ac)
        ->and($vg->vac)->toBe($vg->bac - $vg->eac)
        ->and(saludPorUmbrales($vg->cpi, $vg->spi))->toBe($salud);
})->with('casos conocidos');

it('devuelve los 14 KPIs con las claves del catálogo de indicadores', function (string $caso) {
    $kpis = CasosConocidos::{$caso}('p1');

    expect($kpis)->toBeInstanceOf(KpisProyecto::class)
        ->and($kpis->proyectoId)->toBe('p1')
        ->and(array_keys($kpis->valores()))->toEqualCanonicalizing(array_column(CatalogoInicial::indicadores(), 'clave'))
        ->and($kpis->valores()['cpi'])->toBe($kpis->cpi)
        ->and($kpis->cpi)->toBe($kpis->valorGanado->cpi)
        ->and($kpis->spi)->toBe($kpis->valorGanado->spi);
})->with(['enPlan', 'sobrecosto', 'retrasado']);

it('implementa la interfaz, usa el caso en plan por defecto y deja fijar un resultado por proyecto', function () {
    $doble = new ServicioIndicadoresDePrueba;
    $corte = CarbonImmutable::parse('2026-11-30');
    $a = proyectoEnMemoria('a');
    $b = proyectoEnMemoria('b');

    $doble->fijar($b, CasosConocidos::sobrecosto('b', $corte));

    expect($doble)->toBeInstanceOf(ServicioIndicadores::class)
        ->and($doble->valorGanado($a, $corte)->cpi)->toBe(CasosConocidos::enPlan('a')->valorGanado->cpi)
        ->and($doble->valorGanado($a, $corte)->fechaCorte->toDateString())->toBe('2026-11-30')
        ->and($doble->kpisDeProyecto($b, $corte)->cpi)->toBe(0.8)
        ->and($doble->llamadas())->toBe([
            ['metodo' => 'valorGanado', 'proyectoId' => 'a', 'fechaCorte' => '2026-11-30'],
            ['metodo' => 'valorGanado', 'proyectoId' => 'a', 'fechaCorte' => '2026-11-30'],
            ['metodo' => 'kpisDeProyecto', 'proyectoId' => 'b', 'fechaCorte' => '2026-11-30'],
        ]);
});

it('agrega el portafolio sumando BAC, AC y EV y recalculando los índices', function () {
    $doble = new ServicioIndicadoresDePrueba;
    $corte = CarbonImmutable::parse('2026-12-01');
    $doble->fijar(proyectoEnMemoria('b'), CasosConocidos::sobrecosto('b', $corte));

    $portafolio = $doble->kpisDePortafolio([proyectoEnMemoria('a'), proyectoEnMemoria('b')], $corte);

    expect($portafolio)->toBeInstanceOf(KpisPortafolio::class)
        ->and($portafolio->presupuestoTotal)->toBe(20_000_000)
        ->and($portafolio->ejecutadoTotal)->toBe(4_800_000 + 5_625_000)
        ->and($portafolio->valorGanadoTotal)->toBe(5_000_000 + 4_500_000)
        ->and($portafolio->cpi)->toEqualWithDelta(9_500_000 / 10_425_000, 0.00001)
        ->and($portafolio->spi)->toEqualWithDelta(9_500_000 / 10_000_000, 0.00001)
        ->and(array_keys($portafolio->proyectos))->toBe(['a', 'b'])
        ->and($doble->llamadas()[0]['metodo'])->toBe('kpisDePortafolio')
        ->and($doble->llamadas()[0]['proyectoId'])->toBeNull();
});

it('no tiene implementación registrada en la 003: la registra la spec 008', function () {
    app(ServicioIndicadores::class);
})->throws(BindingResolutionException::class);
