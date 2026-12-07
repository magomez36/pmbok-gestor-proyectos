<?php

use App\Services\Control\ImporteConSigno;

// Spec 008, FR-007: importe en formato español, con signo porque un cambio puede reducir el costo.

it('convierte el texto a centavos sin pasar por decimales', function (string $texto, ?int $centavos) {
    expect(ImporteConSigno::aCentavos($texto))->toBe($centavos);
})->with([
    ['15000', 1_500_000], ['15.000,50', 1_500_050], ['-1.200,5', -120_050], ['−300', -30_000], [' 0,07 ', 7], ['0', 0],
    ['', null], ['mil', null], ['1,234', null], ['1.50', null], ['12.34,00', null], ['99999999999999', null],
]);

it('escribe los centavos como los lee', function (int $centavos, string $texto) {
    expect(ImporteConSigno::desdeCentavos($centavos))->toBe($texto)
        ->and(ImporteConSigno::aCentavos($texto))->toBe($centavos);
})->with([[1_500_050, '15000,50'], [-7, '-0,07'], [0, '0,00']]);
