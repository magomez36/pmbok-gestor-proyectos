<?php

use App\Services\Inicio\FechasInicio;
use App\Support\Fechas;
use Carbon\CarbonImmutable;

// Spec 004: días del calendario y fecha de la aprobación (FR-019; research D-11 actualizada).

beforeEach(function () {
    config(['app.display_timezone' => 'America/Guayaquil']);
});

it('guarda un día escrito por la persona a medianoche UTC, como manda el contrato de la 003', function () {
    $dia = FechasInicio::diaDelCalendario('2026-03-15');

    expect($dia->toIso8601ZuluString())->toBe('2026-03-15T00:00:00Z');
});

it('convierte un día del calendario guardado a medianoche UTC en el mismo día de la zona de presentación', function (string $escrito, string $visible) {
    $guardado = CarbonImmutable::parse($escrito.' 00:00:00', 'UTC');

    $paraMostrar = FechasInicio::diaVisible($guardado);

    expect($paraMostrar->getTimezone()->getName())->toBe('America/Guayaquil')
        ->and(Fechas::formatear($paraMostrar, 'fecha'))->toBe($visible)
        ->and(Fechas::atributoDatetime($paraMostrar, 'fecha'))->toBe($escrito);
})->with([
    'día normal' => ['2026-03-15', '15/03/2026'],
    'fin de mes' => ['2026-04-30', '30/04/2026'],
    'fin de febrero bisiesto' => ['2028-02-29', '29/02/2028'],
    'fin de año' => ['2026-12-31', '31/12/2026'],
    'primero de año' => ['2027-01-01', '01/01/2027'],
]);

it('sin la conversión, la medianoche UTC se vería un día antes en Guayaquil (por qué existe diaVisible)', function () {
    expect(Fechas::formatear(CarbonImmutable::parse('2026-03-15 00:00:00', 'UTC'), 'fecha'))->toBe('14/03/2026');
});

it('devuelve null si no hay día', function () {
    expect(FechasInicio::diaVisible(null))->toBeNull();
});

it('guarda la fecha de la aprobación a las 12:00 UTC del día escrito', function () {
    expect(FechasInicio::mediodiaUtc('2026-12-31'))->toBe('2026-12-31T12:00:00Z');
});

it('la fecha de la aprobación guardada a mediodía UTC se ve el mismo día en zonas de UTC-11 a UTC+11', function (string $zona) {
    config(['app.display_timezone' => $zona]);

    $guardada = CarbonImmutable::parse(FechasInicio::mediodiaUtc('2026-03-31'));

    expect(Fechas::formatear($guardada, 'fecha'))->toBe('31/03/2026');
})->with(['America/Guayaquil', 'Pacific/Pago_Pago', 'Pacific/Noumea', 'UTC']);

it('rechaza un texto que no es un día AAAA-MM-DD válido', function (string $texto) {
    expect(fn () => FechasInicio::diaDelCalendario($texto))->toThrow(InvalidArgumentException::class)
        ->and(fn () => FechasInicio::mediodiaUtc($texto))->toThrow(InvalidArgumentException::class);
})->with(['2026-02-30', '15/03/2026', '', '2026-3-5']);
