<?php

use App\Models\Enums\SentidoIndicador;
use App\Services\Cmi\Tendencia;

// Spec 010, FR-003; research D-03: dirección según las dos últimas mediciones y el sentido del indicador.

it('dice si el indicador mejora o empeora', function (array $valores, SentidoIndicador $sentido, string $direccion) {
    expect((new Tendencia($valores, $sentido))->direccion())->toBe($direccion);
})->with([
    'sube y mayor es mejor' => [['2026-10-01' => 0.8, '2026-11-01' => 0.9], SentidoIndicador::MayorEsMejor, 'Mejora'],
    'baja y mayor es mejor' => [['2026-10-01' => 0.9, '2026-11-01' => 0.8], SentidoIndicador::MayorEsMejor, 'Empeora'],
    'sube y menor es mejor' => [['2026-10-01' => 1.0, '2026-11-01' => 3.0], SentidoIndicador::MenorEsMejor, 'Empeora'],
    'baja y menor es mejor' => [['2026-10-01' => 3.0, '2026-11-01' => 1.0], SentidoIndicador::MenorEsMejor, 'Mejora'],
    'igual' => [['2026-10-01' => 3.0, '2026-11-01' => 3.0], SentidoIndicador::MenorEsMejor, 'Sin cambios'],
    'solo cuentan las dos últimas' => [['2026-09-01' => 5.0, '2026-10-01' => 1.0, '2026-11-01' => 2.0], SentidoIndicador::MayorEsMejor, 'Mejora'],
    'una medición' => [['2026-10-01' => 3.0], SentidoIndicador::MayorEsMejor, 'Aún no hay tendencia'],
    'ninguna' => [[], SentidoIndicador::MayorEsMejor, 'Aún no hay tendencia'],
]);

it('reparte los puntos de la línea de izquierda a derecha, con el valor más alto arriba', function () {
    expect((new Tendencia(['2026-09-01' => 1.0, '2026-10-01' => 3.0, '2026-11-01' => 2.0], SentidoIndicador::MayorEsMejor))->puntos())->toBe('2,22 50,2 98,12');
});

it('dibuja a media altura una serie que no cambia y nada con menos de dos mediciones', function () {
    expect((new Tendencia(['2026-09-01' => 4.0, '2026-10-01' => 4.0], SentidoIndicador::MayorEsMejor))->puntos())->toBe('2,12 98,12')
        ->and((new Tendencia(['2026-09-01' => 4.0], SentidoIndicador::MayorEsMejor))->puntos())->toBeNull();
});
