<?php

use App\Services\Inicio\CuadranteInteresado;

// Spec 004, historia 4: cuadrante de la matriz de poder e interés (FR-012; research D-03, D-13;
// data-model.md → "Calculado, sin guardar").

it('clasifica cada combinación de poder e interés con el umbral alto en 3', function (int $poder, int $interes) {
    $esperado = match (true) {
        $poder >= 3 && $interes >= 3 => CuadranteInteresado::GestionarDeCerca,
        $poder >= 3 => CuadranteInteresado::MantenerSatisfecho,
        $interes >= 3 => CuadranteInteresado::MantenerInformado,
        default => CuadranteInteresado::Monitorear,
    };

    expect(CuadranteInteresado::deNiveles($poder, $interes))->toBe($esperado);
})->with(range(1, 5))->with(range(1, 5));

it('cuenta el valor medio como alto', function () {
    expect(CuadranteInteresado::deNiveles(3, 3))->toBe(CuadranteInteresado::GestionarDeCerca)
        ->and(CuadranteInteresado::deNiveles(2, 2))->toBe(CuadranteInteresado::Monitorear)
        ->and(CuadranteInteresado::deNiveles(3, 2))->toBe(CuadranteInteresado::MantenerSatisfecho)
        ->and(CuadranteInteresado::deNiveles(2, 3))->toBe(CuadranteInteresado::MantenerInformado);
});

it('rechaza niveles fuera de la escala de 1 a 5', function (int $poder, int $interes) {
    expect(fn () => CuadranteInteresado::deNiveles($poder, $interes))->toThrow(InvalidArgumentException::class);
})->with([[0, 3], [3, 6], [-1, -1]]);

it('da la etiqueta, los ejes, la regla y la estrategia recomendada de cada cuadrante en texto', function () {
    expect(CuadranteInteresado::GestionarDeCerca->etiqueta())->toBe('Gestionar de cerca')
        ->and(CuadranteInteresado::GestionarDeCerca->ejes())->toBe('Poder alto · Interés alto')
        ->and(CuadranteInteresado::GestionarDeCerca->regla())->toBe('Poder 3 o más e interés 3 o más')
        ->and(CuadranteInteresado::MantenerSatisfecho->etiqueta())->toBe('Mantener satisfecho')
        ->and(CuadranteInteresado::MantenerSatisfecho->ejes())->toBe('Poder alto · Interés bajo')
        ->and(CuadranteInteresado::MantenerSatisfecho->regla())->toBe('Poder 3 o más e interés 1 o 2')
        ->and(CuadranteInteresado::MantenerInformado->etiqueta())->toBe('Mantener informado')
        ->and(CuadranteInteresado::MantenerInformado->ejes())->toBe('Poder bajo · Interés alto')
        ->and(CuadranteInteresado::Monitorear->etiqueta())->toBe('Monitorear')
        ->and(CuadranteInteresado::Monitorear->ejes())->toBe('Poder bajo · Interés bajo');

    foreach (CuadranteInteresado::cases() as $cuadrante) {
        expect($cuadrante->estrategiaRecomendada())->not->toBeEmpty();
    }
});

it('ordena los cuadrantes como la matriz clásica: fila de poder alto y, en cada fila, de interés bajo a alto', function () {
    expect(CuadranteInteresado::ordenMatriz())->toBe([
        CuadranteInteresado::MantenerSatisfecho,
        CuadranteInteresado::GestionarDeCerca,
        CuadranteInteresado::Monitorear,
        CuadranteInteresado::MantenerInformado,
    ]);
});
