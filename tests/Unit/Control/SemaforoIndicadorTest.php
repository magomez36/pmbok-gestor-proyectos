<?php

use App\Models\Enums\SentidoIndicador;
use App\Models\IndicadorKpi;
use App\Services\Control\Indicadores\SemaforoIndicador;

// Spec 008, FR-002; research D-10.

it('compara con los umbrales en los dos sentidos, tras redondear a dos decimales', function (SentidoIndicador $sentido, float $verde, float $amarillo, ?float $valor, ?string $color) {
    $indicador = new IndicadorKpi(['sentido' => $sentido, 'umbral_verde' => $verde, 'umbral_amarillo' => $amarillo]);

    expect(SemaforoIndicador::color($indicador, $valor))->toBe($color);
})->with([
    'mayor: en el umbral verde' => [SentidoIndicador::MayorEsMejor, 0.95, 0.85, 0.95, 'verde'],
    'mayor: se ve 0,95' => [SentidoIndicador::MayorEsMejor, 0.95, 0.85, 0.9450001, 'verde'],
    'mayor: amarillo' => [SentidoIndicador::MayorEsMejor, 0.95, 0.85, 0.94, 'amarillo'],
    'mayor: en el umbral amarillo' => [SentidoIndicador::MayorEsMejor, 0.95, 0.85, 0.85, 'amarillo'],
    'mayor: rojo' => [SentidoIndicador::MayorEsMejor, 0.95, 0.85, 0.84, 'rojo'],
    'menor: verde' => [SentidoIndicador::MenorEsMejor, 5.0, 15.0, 5.0, 'verde'],
    'menor: amarillo' => [SentidoIndicador::MenorEsMejor, 5.0, 15.0, 15.0, 'amarillo'],
    'menor: rojo' => [SentidoIndicador::MenorEsMejor, 5.0, 15.0, 15.01, 'rojo'],
    'sin valor' => [SentidoIndicador::MayorEsMejor, 0.95, 0.85, null, null],
]);
