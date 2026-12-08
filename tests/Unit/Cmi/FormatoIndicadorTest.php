<?php

use App\Models\Enums\UnidadIndicador;
use App\Services\Cmi\FormatoIndicador;

// Spec 010, FR-001: valor de un indicador con su unidad y el formato de Ecuador.

it('escribe el valor con su unidad', function (UnidadIndicador $unidad, ?float $valor, string $texto) {
    expect(FormatoIndicador::texto($unidad, $valor))->toBe($texto);
})->with([
    [UnidadIndicador::Indice, 0.9, '0,90'],
    [UnidadIndicador::Indice, 1.0417, '1,04'],
    [UnidadIndicador::Porcentaje, 80.0, '80 %'],
    [UnidadIndicador::Porcentaje, 12.5, '12,5 %'],
    [UnidadIndicador::Porcentaje, -4.0, '-4 %'],
    [UnidadIndicador::Cantidad, 0.0, '0'],
    [UnidadIndicador::Cantidad, 1200.0, '1.200'],
    [UnidadIndicador::Puntuacion, 4.0, '4 de 5'],
    [UnidadIndicador::Horas, 8.25, '8,25 h'],
    [UnidadIndicador::Indice, null, 'Sin datos'],
]);
