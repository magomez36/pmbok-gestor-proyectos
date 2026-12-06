<?php

use App\Support\Dinero;

// Spec 003: importes en centavos de USD mostrados en formato es-EC (research D-08).

it('formatea centavos con separador de miles y dos decimales', function (int $centavos, string $esperado) {
    expect(Dinero::formatear($centavos))->toBe($esperado);
})->with([
    'miles' => [1234567, '$ 12.345,67'],
    'cero' => [0, '$ 0,00'],
    'céntimos' => [5, '$ 0,05'],
    'millones' => [12000000000, '$ 120.000.000,00'],
    'negativo' => [-250050, '-$ 2.500,50'],
]);

it('convierte un importe con decimales a centavos redondeando', function () {
    expect(Dinero::aCentavos(12345.67))->toBe(1234567)
        ->and(Dinero::aCentavos(0.1 + 0.2))->toBe(30)
        ->and(Dinero::aCentavos(19.999))->toBe(2000)
        ->and(Dinero::aCentavos(-2500.5))->toBe(-250050);
});
