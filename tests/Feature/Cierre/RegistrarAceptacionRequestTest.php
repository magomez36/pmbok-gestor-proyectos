<?php

use App\Http\Requests\Cierre\RegistrarAceptacionRequest;
use Illuminate\Support\Facades\Validator;
use Tests\Feature\Cierre\Soporte\Cierre;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;

// Spec 009, FR-005; contracts/rutas-http.md → Formularios.

function validarAceptacion(array $datos): array
{
    $request = new RegistrarAceptacionRequest;

    return Validator::make($datos, $request->rules(), $request->messages(), $request->attributes())->errors()->toArray();
}

beforeEach(fn () => Ejecucion::fijarHora());

it('acepta una aceptación completa con la fecha de hoy en la zona de presentación', function () {
    // A las 22:00 de Ecuador del 15/03 ya es 16/03 en UTC: hoy es el 15.
    expect(validarAceptacion(Cierre::aceptacion()))->toBe([]);
});

it('exige todos los campos', function () {
    expect(array_keys(validarAceptacion([])))->toBe(['aceptado_por', 'rol', 'fecha', 'comentario']);
});

it('rechaza una fecha posterior a hoy o con otro formato', function (string $fecha, string $mensaje) {
    expect(validarAceptacion(Cierre::aceptacion(['fecha' => $fecha]))['fecha'])->toBe([$mensaje]);
})->with([
    'mañana' => ['2027-03-16', 'La fecha de la aceptación no puede ser posterior a hoy.'],
    'formato' => ['15/03/2027', 'La fecha de la aceptación debe tener el formato AAAA-MM-DD.'],
]);

it('limita la longitud de los textos', function () {
    $errores = validarAceptacion(Cierre::aceptacion([
        'aceptado_por' => str_repeat('a', 151), 'rol' => str_repeat('a', 151), 'comentario' => str_repeat('a', 1001),
    ]));

    expect(array_keys($errores))->toBe(['aceptado_por', 'rol', 'comentario']);
});
