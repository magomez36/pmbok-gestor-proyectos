<?php

use App\Services\Inicio\ImporteEnTexto;

// Spec 004, historia 1: presupuesto preliminar escrito en formato español y guardado en centavos
// enteros (FR-001; research D-10; data-model.md → ActaConstitucion.presupuesto_preliminar_centavos).

it('acepta importes en formato español y los convierte a centavos sin redondeos', function (string $texto, int $centavos) {
    expect(ImporteEnTexto::esValido($texto))->toBeTrue()
        ->and(ImporteEnTexto::aCentavos($texto))->toBe($centavos);
})->with([
    ['45000', 4_500_000],
    ['45.000,50', 4_500_050],
    ['45000,5', 4_500_050],
    ['0,01', 1],
    ['1.234.567,89', 123_456_789],
    ['  2500  ', 250_000],
    ['1.000.000.000,00', 100_000_000_000],
]);

it('rechaza textos que no son un importe positivo en formato español', function (string $texto) {
    expect(ImporteEnTexto::esValido($texto))->toBeFalse()
        ->and(fn () => ImporteEnTexto::aCentavos($texto))->toThrow(InvalidArgumentException::class);
})->with([
    'separador de miles mal puesto' => ['45.00,5'],
    'negativo' => ['-1'],
    'tres decimales' => ['1,234'],
    'letras' => ['abc'],
    'cero' => ['0'],
    'cero con decimales' => ['0,00'],
    'vacío' => [''],
    'punto decimal' => ['45000.50'],
    'por encima del máximo' => ['1.000.000.000,01'],
]);

it('escribe los centavos como texto para el formulario, sin separador de miles', function (int $centavos, string $texto) {
    expect(ImporteEnTexto::desdeCentavos($centavos))->toBe($texto);
})->with([
    [4_500_050, '45000,50'],
    [4_500_000, '45000,00'],
    [1, '0,01'],
]);
