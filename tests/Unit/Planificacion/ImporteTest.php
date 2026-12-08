<?php

use App\Services\Planificacion\Importe;

// Spec 006, research D-11: importes en formato español que admiten el cero (costo por hora, valor planificado).

it('convierte importes en formato español a centavos', function (string $texto, int $centavos) {
    expect(Importe::esValido($texto))->toBeTrue()
        ->and(Importe::aCentavos($texto))->toBe($centavos);
})->with([
    'cero' => ['0', 0],
    'cero con decimales' => ['0,00', 0],
    'cero con un decimal' => ['0,0', 0],
    'entero' => ['45000', 4_500_000],
    'con miles y decimales' => ['45.000,50', 4_500_050],
    'un decimal' => ['12,5', 1250],
    'con espacios alrededor' => [' 30,25 ', 3025],
]);

it('rechaza lo que no es un importe válido', function (string $texto) {
    expect(Importe::esValido($texto))->toBeFalse();
})->with([
    'vacío' => [''],
    'negativo' => ['-5'],
    'punto decimal' => ['45.5'],
    'tres decimales' => ['1,234'],
    'letras' => ['cien'],
    'por encima del máximo' => ['1.000.000.001'],
]);

it('lanza un error si se convierte un importe no válido', function () {
    Importe::aCentavos('abc');
})->throws(InvalidArgumentException::class);

it('escribe los centavos como en el formulario', function () {
    expect(Importe::desdeCentavos(0))->toBe('0,00')
        ->and(Importe::desdeCentavos(4_500_050))->toBe('45000,50');
});
