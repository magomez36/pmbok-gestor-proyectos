<?php

use App\Services\Cmi\Semaforo;

// Spec 005, data-model.md → Semaforo (research D-01): umbrales exactos y el peor de varios.

it('da el color según los umbrales, con el límite a favor del color mejor', function (float $valor, Semaforo $esperado) {
    expect(Semaforo::segunUmbrales($valor, 0.95, 0.85))->toBe($esperado);
})->with([
    'por encima' => [1.04, Semaforo::Verde],
    'justo en el verde' => [0.95, Semaforo::Verde],
    'bajo el verde' => [0.94, Semaforo::Amarillo],
    'justo en el amarillo' => [0.85, Semaforo::Amarillo],
    'bajo el amarillo' => [0.84, Semaforo::Rojo],
    'cero' => [0.0, Semaforo::Rojo],
]);

it('elige el peor de los disponibles e ignora los que no hay', function (array $semaforos, ?Semaforo $esperado) {
    expect(Semaforo::peor(...$semaforos))->toBe($esperado);
})->with([
    'rojo gana' => [[Semaforo::Verde, Semaforo::Rojo, Semaforo::Amarillo], Semaforo::Rojo],
    'amarillo frente a verde' => [[Semaforo::Amarillo, Semaforo::Verde], Semaforo::Amarillo],
    'uno solo' => [[null, Semaforo::Amarillo], Semaforo::Amarillo],
    'ninguno' => [[null, null], null],
]);

it('tiene etiqueta en español', function () {
    expect(array_map(fn (Semaforo $s) => $s->etiqueta(), Semaforo::cases()))->toBe(['Verde', 'Amarillo', 'Rojo']);
});
