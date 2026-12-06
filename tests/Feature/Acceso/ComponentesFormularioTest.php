<?php

use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

beforeEach(fn () => View::addNamespace('pruebas', base_path('tests/Feature/Acceso/Vistas')));

function renderizarFormularioDePrueba(array $errores = []): string
{
    $bolsa = new ViewErrorBag;
    $bolsa->put('default', new MessageBag($errores));

    // Como ShareErrorsFromSession: los errores se comparten con todas las vistas, también los componentes.
    View::share('errors', $bolsa);

    return view('pruebas::formulario')->render();
}

it('asocia cada etiqueta visible con su campo y marca los obligatorios', function () {
    $html = renderizarFormularioDePrueba();

    expect($html)->toContain('<label for="campo-email"')
        ->and($html)->toContain('id="campo-email"')
        ->and($html)->toContain('name="email"')
        ->and($html)->toContain('autocomplete="username"')
        ->and($html)->toContain('spellcheck="false"')
        ->and($html)->toContain('required')
        ->and($html)->toContain('aria-describedby="campo-email-ayuda"')
        ->and($html)->not->toContain('aria-invalid');
});

it('muestra el error en línea, lo enlaza con aria-describedby y marca el campo como inválido', function () {
    $html = renderizarFormularioDePrueba(['email' => ['El correo no es válido.']]);

    expect($html)->toContain('aria-invalid="true"')
        ->and($html)->toContain('aria-describedby="campo-email-ayuda campo-email-error"')
        ->and($html)->toContain('id="campo-email-error"')
        ->and($html)->toContain('El correo no es válido.');
});

it('muestra un resumen de errores enfocable con enlaces a cada campo', function () {
    $html = renderizarFormularioDePrueba(['email' => ['El correo no es válido.'], 'rol' => ['Elige un rol.']]);

    expect($html)->toContain('id="resumen-errores"')
        ->and($html)->toContain('tabindex="-1"')
        ->and($html)->toContain('autofocus')
        ->and($html)->toContain('href="#campo-email"')
        ->and($html)->toContain('href="#campo-rol"')
        ->and($html)->toContain('Revisa los siguientes campos');
});

it('no muestra el resumen si no hay errores', function () {
    expect(renderizarFormularioDePrueba())->not->toContain('resumen-errores');
});

it('agrupa las opciones de radio en un fieldset con leyenda y descripción', function () {
    $html = renderizarFormularioDePrueba(['rol' => ['Elige un rol.']]);

    expect($html)->toContain('<fieldset')
        ->and($html)->toContain('<legend')
        ->and($html)->toContain('type="radio"')
        ->and($html)->toContain('id="campo-rol"')
        ->and($html)->toContain('for="campo-rol"')
        ->and($html)->toContain('for="campo-rol-administrador"')
        ->and($html)->toContain('id="campo-rol-error"');
});

it('nunca devuelve el valor de un campo de contraseña', function () {
    session()->flashInput(['password' => 'secreta-123', 'email' => 'ana@x.com']);
    request()->setLaravelSession(app('session.store'));

    $html = renderizarFormularioDePrueba();

    expect($html)->not->toContain('secreta-123')
        ->and($html)->toContain('value="ana@x.com"');
});

it('pinta los botones con foco visible y un área de pulsación suficiente', function () {
    $html = renderizarFormularioDePrueba();

    expect($html)->toContain('type="submit"')
        ->and($html)->toContain('focus-visible:outline')
        ->and($html)->toContain('min-h-11');
});
