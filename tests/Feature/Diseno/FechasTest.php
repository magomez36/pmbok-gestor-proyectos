<?php

/*
 * Fechas visibles (App\Support\Fechas y x-ui.fecha): se guardan en UTC y se muestran en la zona de presentación
 * (config app.display_timezone) sin cambiar app.timezone.
 */

use App\Support\Fechas;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Blade;

beforeEach(function () {
    config(['app.display_timezone' => 'America/Guayaquil']);
});

afterEach(function () {
    CarbonImmutable::setTestNow();
});

it('muestra en la zona de presentación una fecha guardada en UTC, sin cambiar app.timezone', function () {
    $utc = CarbonImmutable::parse('2026-12-06 03:30:15', 'UTC');

    expect(Fechas::zona())->toBe('America/Guayaquil')
        ->and(config('app.timezone'))->toBe('UTC')
        ->and(Fechas::formatear($utc, 'fecha'))->toBe('05/12/2026')
        ->and(Fechas::formatear($utc))->toBe('05/12/2026 22:30')
        ->and(Fechas::formatear($utc, 'fecha-hora-segundos'))->toBe('05/12/2026 22:30:15')
        ->and(Fechas::formatear($utc, 'larga'))->toBe('Sábado, 5 de diciembre de 2026')
        ->and($utc->timezoneName)->toBe('UTC');
});

it('devuelve el texto de vacío sin fecha y rechaza un formato desconocido', function () {
    expect(Fechas::formatear(null, 'fecha', 'Nunca'))->toBe('Nunca')
        ->and(fn () => Fechas::formatear(CarbonImmutable::now(), 'corta'))->toThrow(InvalidArgumentException::class, 'Formato de fecha desconocido');
});

it('calcula "ahora" en la zona de presentación: a las 03:00 UTC todavía es el día anterior en Guayaquil', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-06 03:00:00', 'UTC'));

    expect(Fechas::ahora()->format('Y-m-d H:i'))->toBe('2026-12-05 22:00')
        ->and(Fechas::formatear(Fechas::ahora(), 'larga'))->toBe('Sábado, 5 de diciembre de 2026');
});

it('pinta un <time> con el instante en UTC o el día local según el formato', function () {
    $utc = CarbonImmutable::parse('2026-12-06 03:30:15', 'UTC');

    expect(Blade::render('<x-ui.fecha :valor="$f" formato="fecha-hora-segundos" />', ['f' => $utc]))
        ->toContain('<time datetime="2026-12-06T03:30:15Z">05/12/2026 22:30:15</time>')
        ->and(Blade::render('<x-ui.fecha :valor="$f" formato="larga" />', ['f' => $utc]))
        ->toContain('<time datetime="2026-12-05">Sábado, 5 de diciembre de 2026</time>')
        ->and(trim(Blade::render('<x-ui.fecha :valor="null" vacio="Nunca" />')))->toBe('Nunca');
});
