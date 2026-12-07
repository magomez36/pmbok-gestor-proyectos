<?php

use App\Models\IndicadorKpi;
use App\Services\Cmi\Desempeno;
use App\Services\Cmi\EvaluadorSalud;
use App\Services\Cmi\Semaforo;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 005, FR-003 a FR-005: salud = peor semáforo entre CPI y SPI con los umbrales del catálogo (research D-01, D-02).

beforeEach(fn () => $this->seed(CatalogoInicialSeeder::class));

it('calcula la salud con el peor de los dos índices', function (?float $cpi, ?float $spi, Semaforo $salud, ?Semaforo $costo, ?Semaforo $cronograma, string $explicacion) {
    $resultado = app(EvaluadorSalud::class)->evaluar(new Desempeno($cpi, $spi));

    expect($resultado->semaforo)->toBe($salud)
        ->and($resultado->costo)->toBe($costo)
        ->and($resultado->cronograma)->toBe($cronograma)
        ->and($resultado->explicacion)->toBe($explicacion);
})->with([
    'en plan' => [1.0417, 1.0, Semaforo::Verde, Semaforo::Verde, Semaforo::Verde, 'Dentro del plan'],
    'sobrecosto (PRY-003)' => [0.82, 0.93, Semaforo::Rojo, Semaforo::Rojo, Semaforo::Amarillo, 'Costo fuera del plan'],
    'retraso (PRY-004)' => [0.97, 0.89, Semaforo::Amarillo, Semaforo::Verde, Semaforo::Amarillo, 'Cronograma en riesgo'],
    'los dos igual de mal' => [0.5, 0.6, Semaforo::Rojo, Semaforo::Rojo, Semaforo::Rojo, 'Costo y cronograma fuera del plan'],
    'solo CPI' => [0.9, null, Semaforo::Amarillo, Semaforo::Amarillo, null, 'Costo en riesgo'],
    'solo SPI' => [null, 0.99, Semaforo::Verde, null, Semaforo::Verde, 'Dentro del plan'],
    'sin datos' => [null, null, Semaforo::Verde, null, null, 'Sin mediciones todavía'],
]);

it('distingue una salud medida de una sin datos', function () {
    $evaluador = app(EvaluadorSalud::class);

    expect($evaluador->evaluar(new Desempeno(null, null))->medida)->toBeFalse()
        ->and($evaluador->evaluar(new Desempeno(null, 1.0))->medida)->toBeTrue();
});

it('compara el mismo valor de dos decimales que se muestra', function () {
    $desempeno = new Desempeno(0.9461, 0.8449);

    expect($desempeno->cpi)->toBe(0.95)
        ->and($desempeno->spi)->toBe(0.84)
        ->and(app(EvaluadorSalud::class)->evaluar($desempeno)->costo)->toBe(Semaforo::Verde)
        ->and(app(EvaluadorSalud::class)->evaluar($desempeno)->cronograma)->toBe(Semaforo::Rojo);
});

it('usa los umbrales de cada indicador del catálogo', function () {
    IndicadorKpi::query()->where('clave', 'spi')->firstOrFail()->update(['umbral_verde' => 0.8, 'umbral_amarillo' => 0.7]);

    $salud = app(EvaluadorSalud::class)->evaluar(new Desempeno(0.82, 0.82));

    expect($salud->costo)->toBe(Semaforo::Rojo)->and($salud->cronograma)->toBe(Semaforo::Verde);
});

it('usa los umbrales por defecto si el catálogo no tiene el indicador', function () {
    IndicadorKpi::query()->delete();

    $salud = app(EvaluadorSalud::class)->evaluar(new Desempeno(0.95, 0.85));

    expect($salud->costo)->toBe(Semaforo::Verde)->and($salud->cronograma)->toBe(Semaforo::Amarillo);
});
