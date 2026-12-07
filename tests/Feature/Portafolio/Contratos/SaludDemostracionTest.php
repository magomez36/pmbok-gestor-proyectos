<?php

use App\Models\Actividad;
use App\Models\CostoReal;
use App\Models\IndicadorKpi;
use App\Models\LineaBase;
use App\Models\MedicionKpi;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use Carbon\CarbonImmutable;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 7: la salud de los proyectos de demostración se puede verificar con la regla de
// referencia del valor ganado (contracts/indicadores.md; research D-05, D-18; FR-034).

beforeEach(function () {
    $this->seed([UsuariosDePruebaSeeder::class, CatalogoInicialSeeder::class, ProyectosDemostracionSeeder::class]);
});

/**
 * Regla de referencia, calculada a partir de los datos crudos.
 *
 * @return array{bac: int, pv: int, ev: int, ac: int, cpi: float|null, spi: float|null}
 */
function valorGanadoDeReferencia(Proyecto $proyecto, CarbonImmutable $corte): array
{
    $vigente = fn (string $tipo) => LineaBase::query()->where('proyecto_id', $proyecto->id)->where('tipo', $tipo)->where('vigente', true)->first();
    // Sin línea base de costo vigente, BAC y PV son 0 y los índices null (contracts/indicadores.md).
    $bac = $vigente('costo')?->contenido['total_centavos'] ?? 0;
    $pv = 0;
    $ev = 0;

    foreach ($vigente('cronograma')?->contenido['actividades'] ?? [] as $planificada) {
        $inicio = CarbonImmutable::parse($planificada['inicio']);
        $fin = CarbonImmutable::parse($planificada['fin']);
        $fraccion = match (true) {
            $corte->lt($inicio) => 0.0,
            $corte->gte($fin) => 1.0,
            default => $inicio->diffInDays($corte) / max(1, $inicio->diffInDays($fin)),
        };
        $pv += (int) round($planificada['valor_planificado_centavos'] * $fraccion);
        $ev += (int) round($planificada['valor_planificado_centavos'] * Actividad::query()->findOrFail($planificada['id'])->porcentaje_avance / 100);
    }

    $ac = (int) RegistroHoras::query()->where('proyecto_id', $proyecto->id)->where('fecha', '<=', $corte)->sum('costo_centavos')
        + (int) CostoReal::query()->where('proyecto_id', $proyecto->id)->where('fecha', '<=', $corte)->sum('monto_centavos');

    return ['bac' => $bac, 'pv' => $pv, 'ev' => $ev, 'ac' => $ac, 'cpi' => $ac > 0 ? $ev / $ac : null, 'spi' => $pv > 0 ? $ev / $pv : null];
}

function saludConCatalogo(?float $cpi, ?float $spi): string
{
    $verde = IndicadorKpi::query()->where('clave', 'cpi')->value('umbral_verde');
    $amarillo = IndicadorKpi::query()->where('clave', 'cpi')->value('umbral_amarillo');
    $peor = min($cpi ?? 1.0, $spi ?? 1.0);

    return $peor >= $verde ? 'verde' : ($peor >= $amarillo ? 'amarillo' : 'rojo');
}

it('da a cada proyecto el CPI, el SPI y la salud de la tabla de demostración', function (string $codigo, ?float $cpi, ?float $spi, string $salud) {
    $proyecto = Proyecto::query()->where('codigo', $codigo)->firstOrFail();
    $vg = valorGanadoDeReferencia($proyecto, CarbonImmutable::today());

    expect($vg['cpi'] === null ? null : round($vg['cpi'], 2))->toBe($cpi)
        ->and($vg['spi'] === null ? null : round($vg['spi'], 2))->toBe($spi)
        ->and(saludConCatalogo($vg['cpi'], $vg['spi']))->toBe($salud);
})->with([
    'PRY-001 (Inicio, sin datos)' => ['PRY-001', null, null, 'verde'],
    'PRY-002 (Planificación, sin ejecución)' => ['PRY-002', null, null, 'verde'],
    'PRY-003 (sobrecosto)' => ['PRY-003', 0.82, 0.93, 'rojo'],
    'PRY-004 (retraso)' => ['PRY-004', 0.97, 0.89, 'amarillo'],
    'PRY-005 (cerrado)' => ['PRY-005', 1.01, 1.0, 'verde'],
]);

it('guarda la última medición de CPI y SPI igual que el cálculo de referencia', function (string $codigo) {
    $proyecto = Proyecto::query()->where('codigo', $codigo)->firstOrFail();
    $vg = valorGanadoDeReferencia($proyecto, CarbonImmutable::today());
    $ultima = fn (string $indicador) => MedicionKpi::query()->where('proyecto_id', $proyecto->id)->where('indicador', $indicador)->orderByDesc('fecha_corte')->firstOrFail();

    expect($ultima('cpi')->valor)->toBe(round($vg['cpi'], 2))
        ->and($ultima('spi')->valor)->toBe(round($vg['spi'], 2))
        ->and($ultima('cpi')->fecha_corte->toDateString())->toBe(CarbonImmutable::today()->toDateString())
        ->and($ultima('satisfaccion_sponsor')->origen->value)->toBe('manual');
})->with(['PRY-003', 'PRY-004', 'PRY-005']);

it('cuadra el presupuesto: la línea base de costo suma las partidas sin la reserva y el cronograma reparte el BAC', function (string $codigo) {
    $proyecto = Proyecto::query()->where('codigo', $codigo)->firstOrFail();
    $costo = LineaBase::query()->where('proyecto_id', $proyecto->id)->where('tipo', 'costo')->where('vigente', true)->firstOrFail();
    $cronograma = LineaBase::query()->where('proyecto_id', $proyecto->id)->where('tipo', 'cronograma')->where('vigente', true)->firstOrFail();

    expect($costo->contenido['total_centavos'])->toBe(array_sum(array_map(fn ($p) => $p['es_reserva'] ? 0 : $p['monto_centavos'], $costo->contenido['partidas'])))
        ->and(array_sum(array_column($cronograma->contenido['actividades'], 'valor_planificado_centavos')))->toBe($costo->contenido['total_centavos']);
})->with(['PRY-002', 'PRY-003', 'PRY-004', 'PRY-005']);
