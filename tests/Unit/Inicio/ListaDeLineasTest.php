<?php

use App\Services\Inicio\ListaDeLineas;

// Spec 004, historia 1: supuestos y restricciones escritos uno por línea (FR-001; research D-12).

it('separa por líneas, recorta espacios y quita las líneas vacías', function () {
    $texto = "  El equipo dedica dos personas.  \r\n\r\n\nLos usuarios clave participan en las pruebas.\n   \n";

    expect(ListaDeLineas::desdeTexto($texto))->toBe([
        'El equipo dedica dos personas.',
        'Los usuarios clave participan en las pruebas.',
    ]);
});

it('devuelve una lista vacía con un texto vacío o nulo', function (?string $texto) {
    expect(ListaDeLineas::desdeTexto($texto))->toBe([]);
})->with([null, '', "  \n \n"]);

it('une una lista en un texto con un elemento por línea para el formulario', function () {
    expect(ListaDeLineas::aTexto(['Uno.', 'Dos.']))->toBe("Uno.\nDos.")
        ->and(ListaDeLineas::aTexto([]))->toBe('');
});
