<?php

use App\Services\Ejecucion\Horas;
use App\Services\Ejecucion\Hoy;
use Carbon\CarbonImmutable;

// Spec 007, research D-10 y D-11: "hoy" en la zona de presentación y horas escritas con coma decimal.

afterEach(fn () => CarbonImmutable::setTestNow());

it('da el día de hoy de la persona, aunque en UTC ya sea mañana', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-03-16 03:00:00', 'UTC')); // 22:00 del 15/03 en Ecuador

    expect(Hoy::dia()->toIso8601ZuluString())->toBe('2027-03-15T00:00:00Z')
        ->and(Hoy::texto())->toBe('2027-03-15');
});

it('interpreta las horas escritas con coma decimal', function (string $texto, float $horas) {
    expect(Horas::esValido($texto))->toBeTrue()->and(Horas::aNumero($texto))->toBe($horas);
})->with([
    'entero' => ['8', 8.0],
    'un decimal' => ['2,5', 2.5],
    'dos decimales' => ['0,25', 0.25],
    'máximo' => ['24', 24.0],
    'con espacios' => [' 1,75 ', 1.75],
]);

it('rechaza horas no válidas', function (string $texto) {
    expect(Horas::esValido($texto))->toBeFalse();
})->with(['cero' => ['0'], 'más de 24' => ['24,5'], 'punto decimal' => ['2.5'], 'tres decimales' => ['1,125'], 'texto' => ['ocho'], 'vacío' => ['']]);

it('lanza un error al convertir horas no válidas', fn () => Horas::aNumero('x'))->throws(InvalidArgumentException::class);

it('escribe las horas con coma decimal', function () {
    expect(Horas::aTexto(2.5))->toBe('2,5')->and(Horas::aTexto(8.0))->toBe('8')->and(Horas::aTexto(0.25))->toBe('0,25');
});
